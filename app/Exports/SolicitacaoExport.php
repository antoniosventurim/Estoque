<?php

namespace App\Exports;

use App\Models\PurchaseRequest;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SolicitacaoExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    private int $row = 1;

    public function __construct(private readonly PurchaseRequest $request) {}

    public function collection(): Collection
    {
        return $this->request->items()
            ->with('product.category', 'product.unitModel')
            ->get()
            ->filter(fn ($item) => $item->product !== null)
            ->values();
    }

    public function headings(): array
    {
        return ['#', 'Produto', 'Categoria', 'Unidade', 'Quantidade', 'Recebido', 'Pendente'];
    }

    public function map($item): array
    {
        $product = $item->product;

        return [
            $this->row++,
            $product->name,
            $product->category->name ?? '—',
            $product->unitModel->name ?? $product->unit,
            $item->quantity,
            $item->received_quantity,
            $item->missing_quantity,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
