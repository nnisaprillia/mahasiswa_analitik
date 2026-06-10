<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mahasiswa;
use App\Services\DecisionTree;

class ClassificationController extends Controller
{
    private $decisionTree;

    public function __construct()
    {
        $this->decisionTree = new DecisionTree();
    }

    private function categorizeData($data)
    {
        $result = [];
        foreach ($data as $m) {
            $result[] = [
                'ipk' => $m->ipk >= 3 ? 'Tinggi' : 'Rendah',
                'kehadiran' => $m->kehadiran >= 80 ? 'Tinggi' : 'Rendah',
                'sks_lulus' => $m->sks_lulus >= 110 ? 'Tinggi' : 'Rendah',
                'status_kerja' => $m->status_kerja,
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
            $categorized = $this->categorizeData($allData);

            // Simple split for accuracy calculation: 80% train, 20% test
            shuffle($categorized);
            $splitIndex = (int)(count($categorized) * 0.8);
            $trainData = array_slice($categorized, 0, $splitIndex);
            $testData = array_slice($categorized, $splitIndex);

            if (!empty($trainData)) {
                $this->decisionTree->train($trainData, ['ipk', 'kehadiran', 'sks_lulus', 'status_kerja']);
                $accuracy = $this->decisionTree->calculateAccuracy($testData);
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

        $categorized = $this->categorizeData($allData);
        $this->decisionTree->train($categorized, ['ipk', 'kehadiran', 'sks_lulus', 'status_kerja']);

        $sample = [
            'ipk' => $request->ipk >= 3 ? 'Tinggi' : 'Rendah',
            'kehadiran' => $request->kehadiran >= 80 ? 'Tinggi' : 'Rendah',
            'sks_lulus' => $request->sks_lulus >= 110 ? 'Tinggi' : 'Rendah',
            'status_kerja' => $request->status_kerja
        ];

        $hasil = $this->decisionTree->predict($sample);

        return redirect('/')
            ->with('prediction', $hasil);
    }
}