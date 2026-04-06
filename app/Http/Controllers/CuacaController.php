<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CuacaController extends Controller
{
    public function index()
    {
        return view('cuaca', [
            'suhu' => null,
            'cuaca' => null,
            'kota' => null,
            'forecast' => [],
            'hourlyForecast' => [],
            'labels' => [],
            'temps' => [],
            'error' => null
        ]);
    }

    public function cek(Request $request)
    {
        $request->validate([
            'kota' => 'required|string|max:100'
        ], [
            'kota.required' => 'Kota tidak boleh kosong'
        ]);

        $kotaInput = $request->kota;
        $apiKey = env('OPENWEATHER_API_KEY');

        try {
            // Ambil current weather
            $currentResponse = Http::timeout(30)->retry(3, 100)
                ->get("https://api.openweathermap.org/data/2.5/weather", [
                    'q' => $kotaInput,
                    'appid' => $apiKey,
                    'units' => 'metric'
                ]);

            if ($currentResponse->failed()) {
                return $this->errorView('Gagal mengambil data cuaca saat ini');
            }

            $currentData = $currentResponse->json();
            $suhu = isset($currentData['main']['temp']) ? round($currentData['main']['temp']) : 0;
            $cuaca = $currentData['weather'][0]['description'] ?? '-';
            $kota = $currentData['name'] ?? $kotaInput;
            $timezoneOffset = $currentData['timezone'] ?? 0;

            // Ambil forecast 5 hari / 3 jam
            $forecastResponse = Http::timeout(30)->retry(3, 100)
                ->get("https://api.openweathermap.org/data/2.5/forecast", [
                    'q' => $kotaInput,
                    'appid' => $apiKey,
                    'units' => 'metric'
                ]);

            if ($forecastResponse->failed()) {
                return $this->errorView('Gagal mengambil data forecast cuaca');
            }

            $forecastData = $forecastResponse->json();

            if (!isset($forecastData['list']) || empty($forecastData['list'])) {
                return $this->errorView('Kota tidak ditemukan');
            }

            $forecast = $forecastData['list'];

            // Buat hourly forecast 24 jam ke depan
            $hourlyForecast = [];
            for ($i = 0; $i < 24; $i++) {
                $targetTime = time() + $i * 3600 + $timezoneOffset; // UTC + offset
                // Cari dua titik 3-hourly terdekat
                $prev = null;
                $next = null;
                foreach ($forecast as $item) {
                    $itemTime = $item['dt'] + $timezoneOffset;
                    if ($itemTime <= $targetTime) $prev = $item;
                    if ($itemTime >= $targetTime) {
                        $next = $item;
                        break;
                    }
                }
                if ($prev && $next) {
                    // Interpolasi linear suhu
                    $t0 = $prev['dt'] + $timezoneOffset;
                    $t1 = $next['dt'] + $timezoneOffset;
                    $temp0 = $prev['main']['temp'];
                    $temp1 = $next['main']['temp'];
                    $temp = $temp0 + ($temp1 - $temp0) * (($targetTime - $t0) / ($t1 - $t0));
                    $temp = round($temp);
                    $desc = $prev['weather'][0]['description']; // ambil description dari prev
                    $hourlyForecast[] = [
                        'time' => gmdate('H:i', $targetTime),
                        'temp' => $temp,
                        'desc' => ucfirst($desc)
                    ];
                }
            }

            // Chart suhu 8 titik pertama hourly
            $labels = array_column(array_slice($hourlyForecast, 0, 8), 'time');
            $temps = array_column(array_slice($hourlyForecast, 0, 8), 'temp');

            return view('cuaca', compact(
                'suhu', 'cuaca', 'kota', 'forecast', 'hourlyForecast', 'labels', 'temps'
            ) + ['error' => null]);

        } catch (\Exception $e) {
            return $this->errorView('Terjadi kesalahan sistem');
        }
    }

    private function errorView($message)
    {
        return view('cuaca', [
            'error' => $message,
            'suhu' => null,
            'cuaca' => null,
            'kota' => null,
            'forecast' => [],
            'hourlyForecast' => [],
            'labels' => [],
            'temps' => []
        ]);
    }
}
