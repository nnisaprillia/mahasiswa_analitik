<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mahasiswa;
use App\Services\KNN;

class ClassificationController extends Controller
{
    private $knn;

    public function __construct()
    {
        $this->knn = new KNN(3); // Using K=3
    }

    private function prepareData($data)
    {
        $result = [];
        foreach ($data as $m) {
            $result[] = [
                'ipk' => (float)$m->ipk,
                'kehadiran' => (float)$m->kehadiran,
                'sks_lulus' => (float)$m->sks_lulus,
                'status_kerja' => $m->status_kerja == 'Ya' ? 1 : 0,
                'tepat_waktu' => $m->tepat_waktu
            ];
        }
        return $result;
    }

    public function index()
    {
        $totalTraining = Mahasiswa::count();
        $accuracy = 0;

        if ($totalTraining > 0) {
            $allData = Mahasiswa::all();
            $prepared = $this->prepareData($allData);

            // Simple split for accuracy calculation: 80% train, 20% test
            shuffle($prepared);
            $splitIndex = (int)(count($prepared) * 0.8);
            $trainData = array_slice($prepared, 0, $splitIndex);
            $testData = array_slice($prepared, $splitIndex);

            if (!empty($trainData) && !empty($testData)) {
                $features = ['ipk', 'kehadiran', 'sks_lulus', 'status_kerja'];
                $this->knn->train($trainData, $features);
                $accuracy = $this->knn->calculateAccuracy($testData, $features);
            }
        }

        return view('klasifikasi', compact('totalTraining', 'accuracy'));
    }

    public function predict(Request $request)
    {
        $request->validate([
            'ipk' => 'required|numeric',
            'kehadiran' => 'required|numeric',
            'sks_lulus' => 'required|numeric',
            'status_kerja' => 'required'
        ]);

        $allData = Mahasiswa::all();
        $total = $allData->count();

        if ($total == 0) {
            return redirect()->back()
                ->with('error', 'Data training tidak ditemukan.');
        }

        $prepared = $this->prepareData($allData);
        $features = ['ipk', 'kehadiran', 'sks_lulus', 'status_kerja'];
        $this->knn->train($prepared, $features);

        $sample = [
            'ipk' => (float)$request->ipk,
            'kehadiran' => (float)$request->kehadiran,
            'sks_lulus' => (float)$request->sks_lulus,
            'status_kerja' => $request->status_kerja == 'Ya' ? 1 : 0
        ];

        $hasil = $this->knn->predict($sample, $features);

        return redirect('/')
            ->with('prediction', $hasil);
    }
}