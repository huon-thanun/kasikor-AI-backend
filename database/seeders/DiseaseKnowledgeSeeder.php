<?php

namespace Database\Seeders;

use App\Models\CareGuide;
use App\Models\CareGuideStep;
use App\Models\Disease;
use App\Models\DiseaseCategory;
use Illuminate\Database\Seeder;

class DiseaseKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $fungal = DiseaseCategory::firstOrCreate(
            ['name' => 'Fungal'],
            ['description' => 'Diseases caused by fungal pathogens.']
        );

        $bacterial = DiseaseCategory::firstOrCreate(
            ['name' => 'Bacterial'],
            ['description' => 'Diseases caused by bacterial pathogens.']
        );

        $viral = DiseaseCategory::firstOrCreate(
            ['name' => 'Viral'],
            ['description' => 'Diseases caused by plant viruses.']
        );

        $samples = [
            [
                'label_key' => 'rice_blast',
                'name' => 'Rice Blast',
                'name_km' => 'ជំងឺប្លាសលើស្រូវ',
                'scientific_name' => 'Magnaporthe oryzae',
                'category_id' => $fungal->id,
                'severity' => 'high',
                'description' => 'Sample knowledge data: Fungal disease affecting rice leaves and panicles.',
                'symptoms' => 'Diamond-shaped lesions with gray centers and brown edges.',
                'symptoms_km' => 'ស្នាមអុជរាងពេជ្រមានពណ៌ប្រផេះនៅកណ្តាល និងគែមពណ៌ត្នោតលើស្លឹកស្រូវ។',
                'prevention' => 'Use resistant varieties and balanced fertilizer.',
                'prevention_km' => 'ជ្រើសរើសពូជធន់ និងប្រើជីមានតុល្យភាព (កុំដាក់អាសូតច្រើនពេក)។',
                'treatment_km' => 'ពិគ្រោះមន្ត្រីកសិកម្ម មុននឹងប្រើប្រាស់ថ្នាំការពារផ្សិតណាមួយ។',
                'steps' => [
                    ['title' => 'ពិនិត្យស្រែជាប្រចាំ', 'instruction' => 'ពិនិត្យស្លឹកស្រូវរកស្នាមអុជរាងពេជ្រ ជាពិសេសនៅដំណាក់កាលលូតលាស់។'],
                    ['title' => 'គ្រប់គ្រងទឹក និងជី', 'instruction' => 'រក្សាកម្រិតទឹកសមស្រប និងជៀសវាងការដាក់ជីអាសូតលើសកម្រិត។'],
                    ['title' => 'ពិគ្រោះមន្ត្រីកសិកម្ម', 'instruction' => 'ពិគ្រោះមន្ត្រីកសិកម្ម ដើម្បីទទួលបានការណែនាំវិធីព្យាបាលត្រឹមត្រូវ។'],
                ],
            ],
            [
                'label_key' => 'bacterial_leaf_blight',
                'name' => 'Bacterial Leaf Blight',
                'name_km' => 'ជំងឺរលួយស្លឹកស្រូវដោយបាក់តេរី',
                'scientific_name' => 'Xanthomonas oryzae pv. oryzae',
                'category_id' => $bacterial->id,
                'severity' => 'high',
                'description' => 'Sample knowledge data: Bacterial disease causing yellowing along leaf margins.',
                'symptoms' => 'Yellowing and drying along leaf edges.',
                'symptoms_km' => 'ស្លឹកឡើងពណ៌លឿង និងស្ងួតតាមគែមស្លឹកពីចុងចុះមកក្រោម។',
                'prevention' => 'Use healthy seeds and keep fields clean.',
                'prevention_km' => 'ប្រើពូជល្អស្អាត និងសម្អាតស្មៅឬកាកសំណល់រុក្ខជាតិក្នុងស្រែ។',
                'treatment_km' => 'ពិគ្រោះមន្ត្រីកសិកម្ម ដើម្បីទទួលបានការណែនាំសមស្របតាមស្ថានភាពស្រែ។',
                'steps' => [
                    ['title' => 'សម្គាល់រោគសញ្ញា', 'instruction' => 'ពិនិត្យគែមស្លឹកស្រូវដែលប្រែពណ៌លឿង ឬស្ងួតក្រៀម។'],
                    ['title' => 'បង្ហូរទឹកចេញបណ្តោះអាសន្ន', 'instruction' => 'ជៀសវាងការលិចទឹកជ្រៅពេកនៅពេលមានភ្លៀងឬខ្យល់ខ្លាំង។'],
                    ['title' => 'ពិគ្រោះមន្ត្រីកសិកម្ម', 'instruction' => 'ពិគ្រោះមន្ត្រីកសិកម្ម ក្នុងតំបន់មុនប្រើថ្នាំព្យាបាលណាមួយ។'],
                ],
            ],
            [
                'label_key' => 'mango_anthracnose',
                'name' => 'Anthracnose',
                'name_km' => 'ជំងឺអង់ត្រាក់ណូសលើស្វាយ',
                'scientific_name' => 'Colletotrichum spp.',
                'category_id' => $fungal->id,
                'severity' => 'moderate',
                'description' => 'Sample knowledge data: Fungal disease affecting mango leaves and fruits.',
                'symptoms' => 'Dark sunken spots on fruits and leaves.',
                'symptoms_km' => 'ស្នាមអុជខ្មៅរលួយផតចូលលើផ្លែ និងស្លឹកស្វាយ។',
                'prevention' => 'Prune infected parts and improve airflow.',
                'prevention_km' => 'កាត់មែកដែលមានជំងឺចេញ និងរក្សាខ្យល់ចេញចូលល្អក្នុងចម្ការ។',
                'treatment_km' => 'ពិគ្រោះមន្ត្រីកសិកម្ម សម្រាប់វិធីការពារ និងការគ្រប់គ្រងប្រកបដោយសុវត្ថិភាព។',
                'steps' => [
                    ['title' => 'កាត់សម្អាតមែកឈឺ', 'instruction' => 'ប្រមូលស្លឹក និងផ្លែដែលមានស្នាមអុជខ្មៅយកទៅបំផ្លាញចោល។'],
                    ['title' => 'ពិគ្រោះមន្ត្រីកសិកម្ម', 'instruction' => 'ពិគ្រោះមន្ត្រីកសិកម្ម មុនអនុវត្តវិធានការព្យាបាលណាមួយ។'],
                ],
            ],
            [
                'label_key' => 'tomato_yellow_leaf_curl',
                'name' => 'Tomato Yellow Leaf Curl',
                'name_km' => 'ជំងឺរួញស្លឹកលឿងលើប៉េងប៉ោះ',
                'scientific_name' => 'Tomato yellow leaf curl virus',
                'category_id' => $viral->id,
                'severity' => 'high',
                'description' => 'Sample knowledge data: Viral disease transmitted by whiteflies.',
                'symptoms' => 'Yellowing, upward leaf curling and stunted growth.',
                'symptoms_km' => 'ស្លឹកលឿង រួញងើបឡើងលើ និងដើមលូតលាស់យឺត។',
                'prevention' => 'Control whiteflies and use resistant varieties.',
                'prevention_km' => 'ការពាររុយស និងប្រើសំណាញ់ឬពូជធន់ជំងឺ។',
                'treatment_km' => 'ពិគ្រោះមន្ត្រីកសិកម្ម ដើម្បីទទួលបានការណែនាំគ្រប់គ្រងរុយស។',
                'steps' => [
                    ['title' => 'ដកដើមឈឺធ្ងន់ធ្ងរ', 'instruction' => 'ដកដើមដែលឆ្លងធ្ងន់ចេញដើម្បីការពារកុំឲ្យឆ្លងរាលដាល។'],
                    ['title' => 'ពិគ្រោះមន្ត្រីកសិកម្ម', 'instruction' => 'ពិគ្រោះមន្ត្រីកសិកម្ម សម្រាប់វិធានការទប់ស្កាត់រុយស។'],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $disease = Disease::updateOrCreate(
                ['name' => $sample['name']],
                [
                    'category_id' => $sample['category_id'],
                    'label_key' => $sample['label_key'],
                    'name_km' => $sample['name_km'],
                    'scientific_name' => $sample['scientific_name'],
                    'description' => $sample['description'],
                    'symptoms' => $sample['symptoms'],
                    'symptoms_km' => $sample['symptoms_km'],
                    'prevention' => $sample['prevention'],
                    'prevention_km' => $sample['prevention_km'],
                    'treatment_km' => $sample['treatment_km'],
                    'severity' => $sample['severity'],
                    'status' => 'active',
                ]
            );

            $guide = CareGuide::firstOrCreate(
                ['disease_id' => $disease->id, 'title' => $sample['name'].' Care Guide'],
                [
                    'description' => $sample['treatment_km'],
                    'treatment_type' => 'prevention_and_management',
                    'estimated_duration' => '7-14 days',
                ]
            );

            if ($guide->steps()->count() === 0) {
                foreach ($sample['steps'] as $index => $step) {
                    CareGuideStep::create([
                        'care_guide_id' => $guide->id,
                        'step_number' => $index + 1,
                        'title' => $step['title'],
                        'instruction' => $step['instruction'],
                    ]);
                }
            }
        }
    }
}
