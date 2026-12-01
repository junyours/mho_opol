<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChatbotSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [

            // STARTING OPTIONS
 

            [
                'id' => 1,
                'parent_id' => null,
                'button_text' => 'Oras sa Klinik',
                'response_text' => 'Ang Klinik mag abri gikan Lunes hangtod Biyernes, alas 8:00 AM hangtod alas 5:00 PM.',
                'is_starting_option' => true,
                'sort_order' => 1,
            ],

            [
                'id' => 2,
                'parent_id' => null,
                'button_text' => 'Mga Serbisyo',
                'response_text' => 'Ani-a ang mga serbisyo nga among ginahatag. Pilia lang kung unsa imong kinahanglan.',
                'is_starting_option' => true,
                'sort_order' => 2,
            ],

            [
                'id' => 3,
                'parent_id' => null,
                'button_text' => 'Appointments',
                'response_text' => 'Unsa imong gusto mahibal-an bahin sa appointment?',
                'is_starting_option' => true,
                'sort_order' => 3,
            ],



            // CHILDREN OF SERVICES
            // parent_id = 2


            [
                'id' => 4,
                'parent_id' => 2,
                'button_text' => 'Consultation',
                'response_text' => 'Naghatag kami og lain-laing consultation depende sa imong health concern.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],

            [
                'id' => 5,
                'parent_id' => 2,
                'button_text' => 'Laboratory',
                'response_text' => 'Naghatag kami og mga laboratory ug diagnostic tests para makatabang sa pagsusi sa imong kahimtang sa panglawas.',
                'is_starting_option' => false,
                'sort_order' => 2,
            ],

            [
                'id' => 6,
                'parent_id' => 2,
                'button_text' => 'Immunization',
                'response_text' => 'Adunay kami immunization services para sa mga bata ug uban pang kinahanglan og bakuna.',
                'is_starting_option' => false,
                'sort_order' => 3,
            ],



            // CHILDREN OF APPOINTMENTS
            // parent_id = 3


            [
                'id' => 7,
                'parent_id' => 3,
                'button_text' => 'Unsaon Pag-book?',
                'response_text' => 'Para magpa-appointment, pilia ang serbisyo nga imong kinahanglan ug ipadayon ang booking process. Siguraduhon nga sakto ang imong impormasyon bago i-confirm ang appointment.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],

            [
                'id' => 8,
                'parent_id' => 3,
                'button_text' => 'I-cancel ang Appointment',
                'response_text' => 'Kung gusto nimo i-cancel ang imong appointment, adto sa imong appointment details ug pilia ang cancel option.',
                'is_starting_option' => false,
                'sort_order' => 2,
            ],


            // CHILDREN OF CONSULTATION
            // parent_id = 4


            [
                'id' => 9,
                'parent_id' => 4,
                'button_text' => 'Pediatrics',
                'response_text' => 'Ang Pediatrics para sa mga bata. Naghatag kini og check-up, pag-monitor sa pagtubo ug development, vaccination, ug pag-atiman sa kasagarang sakit sa mga bata.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],

            [
                'id' => 10,
                'parent_id' => 4,
                'button_text' => 'General Medicine',
                'response_text' => 'Ang General Medicine para sa general check-up, medical consultation, basic health assessment, ug uban pang kasagarang health concerns.',
                'is_starting_option' => false,
                'sort_order' => 2,
            ],

            [
                'id' => 11,
                'parent_id' => 4,
                'button_text' => 'Internal Medicine',
                'response_text' => 'Ang Internal Medicine nag-atiman sa mga adult patients ug mga kondisyon sama sa high blood pressure, diabetes, ug uban pang internal health problems.',
                'is_starting_option' => false,
                'sort_order' => 3,
            ],

            [
                'id' => 12,
                'parent_id' => 4,
                'button_text' => 'General Surgery',
                'response_text' => 'Ang General Surgery naghatag og consultation para sa mga pasyente nga kinahanglan og surgical assessment, pre-operative check-up, ug post-operative follow-up.',
                'is_starting_option' => false,
                'sort_order' => 4,
            ],



            // CHILDREN OF PEDIATRICS
            // parent_id = 9


            [
                'id' => 13,
                'parent_id' => 9,
                'button_text' => 'Book Pediatrics',
                'response_text' => 'Kung gusto nimo magpa-check-up sa imong anak, pwede ka magpadayon sa appointment booking ug pilia ang Pediatrics.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],



            // CHILDREN OF GENERAL MEDICINE
            // parent_id = 10


            [
                'id' => 14,
                'parent_id' => 10,
                'button_text' => 'Book General Medicine',
                'response_text' => 'Para magpa-general check-up, pilia ang appointment option ug ipadayon ang booking para sa General Medicine.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],


            // CHILDREN OF INTERNAL MEDICINE
            // parent_id = 11


            [
                'id' => 15,
                'parent_id' => 11,
                'button_text' => 'Book Internal Medicine',
                'response_text' => 'Kung kinahanglan nimo og consultation para sa adult health concerns sama sa diabetes o high blood pressure, pwede ka mag-book og Internal Medicine appointment.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],



            // CHILDREN OF GENERAL SURGERY
            // parent_id = 12


            [
                'id' => 16,
                'parent_id' => 12,
                'button_text' => 'Book General Surgery',
                'response_text' => 'Kung kinahanglan nimo og surgical consultation, pwede ka magpadayon sa appointment booking para sa General Surgery.',
                'is_starting_option' => false,
                'sort_order' => 1,
            ],


     
            // BACK TO CONSULTATION
          

            [
                'id' => 17,
                'parent_id' => 4,
                'button_text' => 'Book Consultation',
                'response_text' => 'Pwede ka magpadayon sa appointment booking aron makapili og available nga consultation ug schedule.',
                'is_starting_option' => false,
                'sort_order' => 5,
            ],
        ];

        // Idempotent: the ids are hard-coded so re-running the seeder must
        // update rather than fail on a duplicate primary key. Children are
        // listed after their parent so the self-referencing foreign key holds.
        foreach ($rows as $row) {
            DB::table('chatbot_system')->updateOrInsert(['id' => $row['id']], $row);
        }
    }
}

