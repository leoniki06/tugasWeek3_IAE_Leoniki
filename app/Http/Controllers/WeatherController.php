<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function index()
    {
        $cities = [
            'Jakarta'   => ['lat' => -6.2, 'lon' => 106.8, 'zone' => 'Asia/Jakarta'],     // WIB
            'Bandung'   => ['lat' => -6.9175, 'lon' => 107.6191, 'zone' => 'Asia/Jakarta'], // WIB
            'Surabaya'  => ['lat' => -7.25, 'lon' => 112.75, 'zone' => 'Asia/Jakarta'],   // WIB
            'Medan'     => ['lat' => 3.5952, 'lon' => 98.6722, 'zone' => 'Asia/Jakarta'], // WIB
            'Denpasar'  => ['lat' => -8.65, 'lon' => 115.2167, 'zone' => 'Asia/Makassar'], // WITA
            'Makassar'  => ['lat' => -5.1331, 'lon' => 119.4136, 'zone' => 'Asia/Makassar'], // WITA
            'Padang'    => ['lat' => -0.95, 'lon' => 100.35, 'zone' => 'Asia/Jakarta'],   // WIB
            'Pontianak' => ['lat' => -0.02, 'lon' => 109.34, 'zone' => 'Asia/Makassar'],  // WITA
            'Manado'    => ['lat' => 1.4748, 'lon' => 124.8421, 'zone' => 'Asia/Makassar'], // WITA
            'Palembang' => ['lat' => -2.99, 'lon' => 104.76, 'zone' => 'Asia/Jakarta'],   // WIB
            'Jayapura'  => ['lat' => -2.533, 'lon' => 140.717, 'zone' => 'Asia/Jayapura'], // WIT
            'Ambon'     => ['lat' => -3.695, 'lon' => 128.182, 'zone' => 'Asia/Jayapura'], // WIT
        ];

        $weatherData = [];

        foreach ($cities as $city => $info) {
            try {
                $response = Http::timeout(10)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $info['lat'],
                    'longitude' => $info['lon'],
                    'current_weather' => true,
                    'timezone' => $info['zone'],
                ]);

                if ($response->successful()) {
                    $data = $response->json()['current_weather'];

                    $temperature = round($data['temperature']);
                    $condition = $this->getCondition($data['weathercode']);
                    $time = $this->getLocalTime($info['zone']);

                    $weatherData[$city] = [
                        'temp' => $temperature,
                        'condition' => $condition,
                        'time' => $time,
                        'zone' => $this->getTimeZoneName($info['zone']),
                    ];
                } else {
                    $weatherData[$city] = [
                        'temp' => '-',
                        'condition' => 'Data tidak ditemukan',
                        'time' => '-',
                        'zone' => '-',
                    ];
                }
            } catch (\Exception $e) {
                $weatherData[$city] = [
                    'temp' => '-',
                    'condition' => 'Gagal koneksi',
                    'time' => '-',
                    'zone' => '-',
                ];
            }
        }

        return view('weather', compact('weatherData'));
    }

    private function getCondition($code)
    {
        return match (true) {
            $code == 0 => 'Cerah',
            $code >= 1 && $code <= 3 => 'Berawan',
            $code >= 45 && $code <= 48 => 'Berkabut',
            $code >= 51 && $code <= 67 => 'Gerimis',
            $code >= 71 && $code <= 77 => 'Salju Ringan',
            $code >= 80 && $code <= 82 => 'Hujan',
            $code >= 95 => 'Hujan Lebat',
            default => 'Tidak diketahui',
        };
    }

    private function getLocalTime($timezone)
    {
        return now($timezone)->format('H:i:s');
    }

    private function getTimeZoneName($tz)
    {
        return match ($tz) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => '',
        };
    }
}
