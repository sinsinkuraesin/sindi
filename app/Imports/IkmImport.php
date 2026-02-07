<?php

namespace App\Imports;

use App\Models\Ikm;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class IkmImport implements ToModel, WithHeadingRow, WithValidation
{
    protected array $seenCompanies = [];

    public function headingRow(): int
    {
        return 1;
    }

    public function rules(): array
    {
        return [
            'nm_perusahaan' => [
                'required',
                function ($attribute, $value, $fail) {
                    // normalize (hapus spasi berlebih)
                    $value = preg_replace('/\s+/', ' ', trim((string) $value));

                    if ($value === '' || $value === '-') {
                        $fail('Format tidak sesuai: nm_perusahaan tidak boleh kosong / "-".');
                        return;
                    }

                    $key = mb_strtolower($value);

                    // duplikat di dalam file
                    if (in_array($key, $this->seenCompanies, true)) {
                        $fail("Duplikat nm_perusahaan di file: {$value}");
                        return;
                    }
                    $this->seenCompanies[] = $key;

                    // duplikat di database
                    if (Ikm::where('nm_perusahaan', $value)->exists()) {
                        $fail("nm_perusahaan sudah ada di database: {$value}");
                    }
                },
            ],
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nm_perusahaan.required' => 'Format tidak sesuai: kolom nm_perusahaan wajib ada dan terisi.',
        ];
    }

    public function model(array $row)
    {
        $namaPerusahaan = preg_replace('/\s+/', ' ', trim((string) ($row['nm_perusahaan'] ?? '')));

        $tglInput = null;
        if (!empty($row['tgl_input'])) {
            try {
                if (is_numeric($row['tgl_input'])) {
                    $tglInput = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['tgl_input']);
                } else {
                    $tglInput = Carbon::parse($row['tgl_input']);
                }
            } catch (\Exception $e) {
                $tglInput = now();
            }
        } else {
            $tglInput = now();
        }

        $data = [
            'tgl_input'     => $tglInput,
            'nm_perusahaan' => $namaPerusahaan,

            'nm_pemilik'  => $row['nm_pemilik'] ?? '-',
            'alamatpm'    => $row['alamatpm'] ?? '-',
            'nama_usaha'  => $row['nama_usaha'] ?? '-',
            'alamatpr'    => $row['alamatpr'] ?? '-',
            'nama_kec'    => $row['nama_kec'] ?? '-',
            'telp'        => $row['telp'] ?? '-',
            'email'       => $row['email'] ?? '-',
            'produk'      => $row['produk'] ?? '-',
            'skala'       => $row['skala'] ?? '-',
            'industri_id' => $row['industri_id'] ?? null,
            'jml_tk'      => $row['jml_tk'] ?? 0,
            'nib'         => (string) ($row['nib'] ?? '-'),
            'npwp'        => (string) ($row['npwp'] ?? '-'),
            'kbli'        => $row['kbli'] ?? '-',
            'merk'        => $row['merk'] ?? '-',
            'halal'       => $row['halal'] ?? '-',
            'sni'         => $row['sni'] ?? '-',
            'sppirt'      => $row['sppirt'] ?? '-',
        ];

        return new Ikm($data);
    }
}
