<?php

namespace App\Services;

use App\Domain\Money\AmountInWords;
use App\Models\ServiceContract;
use Carbon\CarbonImmutable;

/**
 * Monta o texto do contrato a partir das cláusulas versionadas em clauses/*.md.
 * Campo opcional vazio vira "não informado" — nenhum trecho some do texto.
 */
class ServiceContractRenderer
{
    public const WARNING = 'Modelo educacional gerado pelo Kemora. Não é aconselhamento jurídico e não substitui a revisão de um advogado antes da assinatura.';

    /**
     * @return list<array{title: string, paragraphs: list<string>}>
     */
    public function clauses(ServiceContract $contract): array
    {
        $values = $this->values($contract);
        $clauses = [];

        foreach ($this->templateFiles() as $file) {
            $markdown = (string) file_get_contents($file);
            $title = 'Cláusula';
            $paragraphs = [];

            foreach (preg_split('/\R{2,}/', trim($markdown)) ?: [] as $block) {
                $block = trim($block);
                if ($block === '') {
                    continue;
                }
                if (str_starts_with($block, '# ')) {
                    $title = trim(substr($block, 2));

                    continue;
                }
                $paragraphs[] = $this->renderParagraph($block, $values);
            }

            $clauses[] = ['title' => $title, 'paragraphs' => $paragraphs];
        }

        if ($contract->extra_clause !== null && trim($contract->extra_clause) !== '') {
            $paragraphs = [];
            foreach (preg_split('/\R{2,}/', trim($contract->extra_clause)) ?: [] as $block) {
                if (trim($block) !== '') {
                    $paragraphs[] = $this->renderParagraph(trim($block), $values);
                }
            }
            $clauses[] = ['title' => 'Disposições adicionais', 'paragraphs' => $paragraphs];
        }

        return $clauses;
    }

    /** @return list<string> */
    private function templateFiles(): array
    {
        $files = glob(base_path('clauses/*.md')) ?: [];
        sort($files);

        return $files;
    }

    /** @return array<string, string> */
    private function values(ServiceContract $contract): array
    {
        $schedule = array_map(
            fn (array $item): string => mb_strtolower($item['label'])
                .' de R$ '.number_format($item['amount_cents'] / 100, 2, ',', '.')
                .' com vencimento em '.$item['due_on']->format('d/m/Y'),
            $contract->paymentSchedule(),
        );

        $starts = CarbonImmutable::parse($contract->starts_on)->format('d/m/Y');
        $vigencia = $contract->ends_on !== null
            ? 'de '.$starts.' a '.CarbonImmutable::parse($contract->ends_on)->format('d/m/Y')
            : 'a partir de '.$starts.', por prazo indeterminado';

        return [
            'contratante' => $contract->contractor_name,
            'contratante_documento_tipo' => ServiceContract::documentKind($contract->contractor_document),
            'contratante_documento' => ServiceContract::formatDocument($contract->contractor_document),
            'contratante_endereco' => $contract->contractor_address ?: 'endereço não informado',
            'contratado' => $contract->provider_name,
            'contratado_documento_tipo' => ServiceContract::documentKind($contract->provider_document),
            'contratado_documento' => ServiceContract::formatDocument($contract->provider_document),
            'contratado_endereco' => $contract->provider_address ?: 'endereço não informado',
            'objeto' => $contract->object,
            'valor' => $contract->formattedAmount(),
            'valor_extenso' => AmountInWords::fromCents($contract->amount_cents),
            'pagamento' => implode('; ', $schedule).'.',
            'vigencia' => $vigencia,
            'foro' => $contract->forum_city.'/'.$contract->forum_uf,
        ];
    }

    /** @param array<string, string> $values */
    private function renderParagraph(string $block, array $values): string
    {
        $text = preg_replace_callback(
            '/\{\{(\w+)\}\}/',
            fn (array $m): string => str_replace('*', '', $values[$m[1]] ?? 'não informado'),
            $block,
        ) ?? $block;

        $escaped = e($text);

        return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
    }
}
