<?php

namespace App\Controllers;

class VehicleComparisonController extends Controller
{
    public function index()
    {
        $comparisonData = [
            'brands' => ['Alfa Romeo', 'Acura', 'Askam', 'Audi', 'BMW', 'Citroen', 'Dacia', 'Fiat', 'Ford', 'Honda', 'Hyundai', 'Mercedes-Benz', 'Opel', 'Peugeot', 'Renault', 'Toyota', 'Volkswagen', 'Volvo'],
            'models' => [
                'Alfa Romeo' => ['Giulia', 'Giulietta', 'Stelvio', 'Tonale'],
                'Acura' => ['Integra', 'MDX', 'RDX', 'TLX'],
                'Askam' => ['Kamyonet', 'Fargo', 'Desoto'],
                'Audi' => ['A3', 'A4', 'A6', 'Q3', 'Q5'],
                'BMW' => ['1 Serisi', '3 Serisi', '5 Serisi', 'X1', 'X3'],
                'Citroen' => ['C3', 'C4', 'C5 Aircross', 'Berlingo'],
                'Dacia' => ['Sandero', 'Duster', 'Jogger'],
                'Fiat' => ['Egea', '500', 'Doblo', 'Fiorino'],
                'Ford' => ['Fiesta', 'Focus', 'Puma', 'Kuga'],
                'Honda' => ['City', 'Civic', 'HR-V', 'CR-V'],
                'Hyundai' => ['i20', 'i30', 'Bayon', 'Tucson'],
                'Mercedes-Benz' => ['A Serisi', 'C Serisi', 'E Serisi', 'GLA'],
                'Opel' => ['Corsa', 'Astra', 'Mokka', 'Grandland'],
                'Peugeot' => ['208', '308', '2008', '3008'],
                'Renault' => ['Clio', 'Megane', 'Taliant', 'Austral'],
                'Toyota' => ['Corolla', 'Yaris', 'C-HR', 'RAV4'],
                'Volkswagen' => ['Polo', 'Golf', 'Passat', 'Tiguan'],
                'Volvo' => ['S60', 'XC40', 'XC60', 'XC90'],
            ],
            'years' => range((int) date('Y'), 2010),
            'bodies' => ['Sedan', 'Hatchback', 'SUV', 'Station Wagon', 'Coupe', 'Panelvan'],
            'motors' => ['1.0', '1.2', '1.4', '1.5', '1.6', '2.0', 'Elektrik'],
            'transmissions' => ['Manuel', 'Otomatik', 'Yarı Otomatik'],
            'packages' => ['Base', 'Comfort', 'Edition', 'Sport', 'Premium', 'Executive'],
            'equipment' => ['Standart', 'Dolu Paket', 'Cam Tavan', 'Deri Koltuk', 'Adaptif Cruise', '360 Kamera'],
        ];

        $this->view('layouts/oto360', [
            'pageTitle' => 'Araç Karşılaştırma',
            'contentView' => 'vehicle/comparison',
            'comparisonData' => $comparisonData,
        ]);
    }
}
