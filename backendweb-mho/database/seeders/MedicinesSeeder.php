<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicinesSeeder extends Seeder
{
    public function run(): void
    {
           $medicines = [
            [
                'generic_name' => 'Paracetamol',
                'medicine_category' => 'Analgesic / Antipyretic',
                'brand_name' => 'Biogesic',
                'indications' => 'Para sa hilanat ug mild hangtod moderate nga kasakit.',
                'contraindications' => 'Dili angay kung adunay grabe nga sakit sa atay o allergy sa paracetamol.',
            ],

            [
                'generic_name' => 'Amoxicillin',
                'medicine_category' => 'Antibiotic',
                'brand_name' => 'Amoxil',
                'indications' => 'Para sa bacterial infections sama sa respiratory, ear, ug urinary tract infections.',
                'contraindications' => 'Dili angay kung adunay allergy sa penicillin o amoxicillin.',
            ],

            [
                'generic_name' => 'Ibuprofen',
                'medicine_category' => 'NSAID',
                'brand_name' => 'Advil',
                'indications' => 'Para sa kasakit, hilanat, muscle pain, ug menstrual pain.',
                'contraindications' => 'Dili angay kung adunay ulcer sa tiyan, grabe nga kidney disease, o NSAID allergy.',
            ],

            [
                'generic_name' => 'Cetirizine',
                'medicine_category' => 'Antihistamine',
                'brand_name' => 'Zyrtec',
                'indications' => 'Para sa allergy, allergic rhinitis, pangatol, ug skin reactions.',
                'contraindications' => 'Dili angay kung adunay allergy sa cetirizine o related antihistamines.',
            ],

            [
                'generic_name' => 'Salbutamol',
                'medicine_category' => 'Bronchodilator',
                'brand_name' => 'Ventolin',
                'indications' => 'Para sa wheezing ug lisod nga pagginhawa tungod sa asthma.',
                'contraindications' => 'Dili angay kung adunay allergy sa salbutamol.',
            ],

            [
                'generic_name' => 'Metformin',
                'medicine_category' => 'Antidiabetic',
                'brand_name' => 'Glucophage',
                'indications' => 'Para sa type 2 diabetes ug pagkontrol sa blood sugar.',
                'contraindications' => 'Dili angay kung adunay grabe nga kidney problem o metabolic acidosis.',
            ],

            [
                'generic_name' => 'Omeprazole',
                'medicine_category' => 'Proton Pump Inhibitor',
                'brand_name' => 'Losec',
                'indications' => 'Para sa acid reflux, heartburn, ug sobrang acid sa tiyan.',
                'contraindications' => 'Dili angay kung adunay allergy sa omeprazole o related medicines.',
            ],

            [
                'generic_name' => 'Losartan',
                'medicine_category' => 'Antihypertensive',
                'brand_name' => 'Cozaar',
                'indications' => 'Para sa high blood pressure ug kidney protection sa pipila ka diabetic patients.',
                'contraindications' => 'Dili angay panahon sa pagbuntis o kung adunay allergy sa losartan.',
            ],

            [
                'generic_name' => 'Amoxicillin/Clavulanic Acid',
                'medicine_category' => 'Antibiotic',
                'brand_name' => 'Co-Amoxiclav',
                'indications' => 'Para sa bacterial infections sa respiratory tract, panit, ug urinary tract.',
                'contraindications' => 'Dili angay kung adunay penicillin allergy o previous liver problems tungod niini.',
            ],

            [
                'generic_name' => 'Cefalexin',
                'medicine_category' => 'Antibiotic',
                'brand_name' => 'Keflex',
                'indications' => 'Para sa bacterial infections sa panit, respiratory tract, ug urinary tract.',
                'contraindications' => 'Dili angay kung adunay seryosong allergy sa cephalosporins o beta-lactams.',
            ],

            [
                'generic_name' => 'Loperamide',
                'medicine_category' => 'Antidiarrheal',
                'brand_name' => 'Imodium',
                'indications' => 'Para sa short-term diarrhea ug pipila ka chronic diarrhea cases.',
                'contraindications' => 'Dili angay kung adunay dugo sa dumi, taas nga hilanat, o certain intestinal infections.',
            ],

            [
                'generic_name' => 'Mefenamic Acid',
                'medicine_category' => 'NSAID',
                'brand_name' => 'Ponstan',
                'indications' => 'Para sa mild hangtod moderate nga kasakit ug menstrual pain.',
                'contraindications' => 'Dili angay kung adunay ulcer, severe kidney disease, o NSAID allergy.',
            ],

            [
                'generic_name' => 'Mefloquine',
                'medicine_category' => 'Antimalarial',
                'brand_name' => 'Lariam',
                'indications' => 'Para sa prevention ug treatment sa malaria.',
                'contraindications' => 'Dili angay kung adunay certain psychiatric conditions, seizure disorders, o allergy sa mefloquine.',
            ],

            [
                'generic_name' => 'Doxycycline',
                'medicine_category' => 'Antibiotic',
                'brand_name' => 'Vibramycin',
                'indications' => 'Para sa bacterial infections ug pipila ka tick-borne infections.',
                'contraindications' => 'Kasagarang dili gihatag sa gagmay nga bata o panahon sa pagbuntis gawas kung gi-recommend sa doktor.',
            ],

            [
                'generic_name' => 'Ranitidine',
                'medicine_category' => 'H2 Receptor Antagonist',
                'brand_name' => 'Zantac',
                'indications' => 'Para sa sobrang acid sa tiyan, heartburn, ug peptic ulcer.',
                'contraindications' => 'Dili angay kung adunay allergy sa ranitidine.',
            ],
        ];

        foreach ($medicines as $medicine) {
            Medicine::firstOrCreate(
                ['generic_name' => $medicine['generic_name']],
                $medicine
            );
        }
    }
}