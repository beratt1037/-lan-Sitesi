<?php

namespace App\Controllers;

class VehicleValuationController extends Controller
{
    public function index()
    {
        $vehicleData = [
            'types' => [
                'Otomobil',
                'Arazi, SUV & Pickup',
                'Minivan & Panelvan',
            ],
            'years' => range((int)date('Y'), 2005),
            'brands' => [
                'Audi', 'BMW', 'BYD', 'Citroen', 'Cupra', 'Dacia', 'Fiat', 'Ford', 'Honda', 'Hyundai',
                'Kia', 'Mercedes-Benz', 'Mini', 'Nissan', 'Opel', 'Peugeot', 'Renault', 'Seat', 'Skoda',
                'Tesla', 'Toyota', 'Volkswagen', 'Volvo',
            ],
            'series' => [
                'Audi' => ['A3', 'A4', 'A5', 'A6', 'Q2', 'Q3', 'Q5', 'Q7'],
                'BMW' => ['1 Serisi', '2 Serisi', '3 Serisi', '4 Serisi', '5 Serisi', 'X1', 'X3', 'X5'],
                'BYD' => ['Atto 3', 'Dolphin', 'Seal', 'Tang'],
                'Citroen' => ['C3', 'C4', 'C5 Aircross', 'Berlingo'],
                'Cupra' => ['Leon', 'Formentor', 'Ateca'],
                'Dacia' => ['Sandero', 'Duster', 'Jogger', 'Logan'],
                'Fiat' => ['Egea', '500', 'Panda', 'Doblo', 'Fiorino'],
                'Ford' => ['Fiesta', 'Focus', 'Puma', 'Kuga', 'Tourneo Courier'],
                'Honda' => ['City', 'Civic', 'Jazz', 'HR-V', 'CR-V'],
                'Hyundai' => ['i10', 'i20', 'i30', 'Bayon', 'Tucson'],
                'Kia' => ['Picanto', 'Rio', 'Ceed', 'Sportage', 'Sorento'],
                'Mercedes-Benz' => ['A Serisi', 'B Serisi', 'C Serisi', 'E Serisi', 'GLA', 'GLC'],
                'Mini' => ['Cooper', 'Countryman', 'Clubman'],
                'Nissan' => ['Micra', 'Juke', 'Qashqai', 'X-Trail'],
                'Opel' => ['Corsa', 'Astra', 'Crossland', 'Grandland', 'Mokka'],
                'Peugeot' => ['208', '308', '2008', '3008', '5008', 'Rifter'],
                'Renault' => ['Clio', 'Megane', 'Taliant', 'Captur', 'Austral'],
                'Seat' => ['Ibiza', 'Leon', 'Arona', 'Ateca'],
                'Skoda' => ['Fabia', 'Scala', 'Octavia', 'Kamiq', 'Karoq', 'Superb'],
                'Tesla' => ['Model 3', 'Model Y', 'Model S', 'Model X'],
                'Toyota' => ['Corolla', 'Yaris', 'C-HR', 'RAV4', 'Hilux'],
                'Volkswagen' => ['Polo', 'Golf', 'Passat', 'T-Roc', 'Tiguan', 'Caddy'],
                'Volvo' => ['S60', 'S90', 'XC40', 'XC60', 'XC90'],
            ],
            'fuels' => ['Benzin', 'Benzin & LPG', 'Dizel', 'Hibrit', 'Elektrik'],
            'bodies' => ['Sedan', 'Hatchback', 'SUV', 'Station Wagon', 'Coupe', 'Panelvan', 'Pickup'],
            'models' => ['Standart', 'Comfort', 'Style', 'Sport', 'Premium', 'Luxury'],
            'packages' => ['Base', 'Comfort', 'Edition', 'Edition M Sport', 'Sport Line', 'AMG Line', 'Executive', 'Prestige'],
        ];

        $this->view('layouts/oto360', [
            'pageTitle' => 'Araç Değerleme',
            'contentView' => 'vehicle/valuation',
            'vehicleData' => $vehicleData,
        ]);
    }
}
