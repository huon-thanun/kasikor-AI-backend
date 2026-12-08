<?php

namespace Database\Seeders;

use App\Models\CareGuide;
use App\Models\CareGuideStep;
use App\Models\Crop;
use App\Models\CropCategory;
use App\Models\Disease;
use App\Models\DiseaseCategory;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KasikorDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            /*
            |--------------------------------------------------------------------------
            | 1. Roles
            |--------------------------------------------------------------------------
            */

            $adminRole = Role::updateOrCreate(
                ['name' => 'admin'],
                ['description' => 'System administrator']
            );

            $farmerRole = Role::updateOrCreate(
                ['name' => 'farmer'],
                ['description' => 'Farmer and normal user']
            );

            /*
            |--------------------------------------------------------------------------
            | 2. Test Users
            |--------------------------------------------------------------------------
            */

            // Preserve existing Test User and password.
            $farmer = User::firstOrCreate(
                ['email' => 'test@example.com'],
                [
                    'role_id' => $farmerRole->id,
                    'name' => 'Test Farmer',
                    'password' => 'password',
                ]
            );

            if ($farmer->role_id !== $farmerRole->id) {
                $farmer->update(['role_id' => $farmerRole->id]);
            }

            // Development-only admin account.
            $admin = User::firstOrCreate(
                ['email' => 'admin@kasikorai.test'],
                [
                    'role_id' => $adminRole->id,
                    'name' => 'Kasikor Admin',
                    'password' => 'KasikorAdmin@123',
                ]
            );

            if ($admin->role_id !== $adminRole->id) {
                $admin->update(['role_id' => $adminRole->id]);
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Crop Categories
            |--------------------------------------------------------------------------
            */

            $cropCategories = [
                'Cereal' => 'Cereal and grain crops',
                'Fruit' => 'Fruit crops',
                'Vegetable' => 'Vegetable crops',
            ];

            $categoryModels = [];

            foreach ($cropCategories as $name => $description) {
                $categoryModels[$name] = CropCategory::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Crops
            |--------------------------------------------------------------------------
            */

            $cropData = [
                [
                    'name' => 'Rice',
                    'scientific_name' => 'Oryza sativa',
                    'category' => 'Cereal',
                    'description' => 'One of the most important food crops in Cambodia.',
                ],
                [
                    'name' => 'Mango',
                    'scientific_name' => 'Mangifera indica',
                    'category' => 'Fruit',
                    'description' => 'A tropical fruit crop widely grown in Cambodia.',
                ],
                [
                    'name' => 'Tomato',
                    'scientific_name' => 'Solanum lycopersicum',
                    'category' => 'Vegetable',
                    'description' => 'A common vegetable crop.',
                ],
                [
                    'name' => 'Chili',
                    'scientific_name' => 'Capsicum annuum',
                    'category' => 'Vegetable',
                    'description' => 'A popular spicy vegetable crop.',
                ],
            ];

            $cropModels = [];

            foreach ($cropData as $data) {
                $cropModels[$data['name']] = Crop::updateOrCreate(
                    ['name' => $data['name']],
                    [
                        'category_id' => $categoryModels[$data['category']]->id,
                        'scientific_name' => $data['scientific_name'],
                        'description' => $data['description'],
                        'status' => 'active',
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Disease Categories
            |--------------------------------------------------------------------------
            */

            $diseaseCategories = [
                'Fungal' => 'Diseases caused by fungal pathogens.',
                'Bacterial' => 'Diseases caused by bacterial pathogens.',
                'Viral' => 'Diseases caused by plant viruses.',
            ];

            $diseaseCategoryModels = [];

            foreach ($diseaseCategories as $name => $description) {
                $diseaseCategoryModels[$name] = DiseaseCategory::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Diseases
            |--------------------------------------------------------------------------
            */

            $diseaseData = [
                [
                    'name' => 'Rice Blast',
                    'scientific_name' => 'Magnaporthe oryzae',
                    'category' => 'Fungal',
                    'severity' => 'high',
                    'description' => 'A fungal disease affecting rice leaves, nodes and panicles.',
                    'symptoms' => 'Diamond-shaped lesions with gray centers and brown edges.',
                    'causes' => 'Infection by the fungus Magnaporthe oryzae.',
                    'prevention' => 'Use resistant varieties and maintain balanced fertilizer.',
                ],
                [
                    'name' => 'Bacterial Leaf Blight',
                    'scientific_name' => 'Xanthomonas oryzae pv. oryzae',
                    'category' => 'Bacterial',
                    'severity' => 'high',
                    'description' => 'A bacterial disease affecting rice leaves.',
                    'symptoms' => 'Yellowing and drying along leaf edges.',
                    'causes' => 'Infection by Xanthomonas oryzae bacteria.',
                    'prevention' => 'Use healthy seeds and maintain field sanitation.',
                ],
                [
                    'name' => 'Anthracnose',
                    'scientific_name' => 'Colletotrichum spp.',
                    'category' => 'Fungal',
                    'severity' => 'moderate',
                    'description' => 'A fungal disease that can affect mango fruits and leaves.',
                    'symptoms' => 'Dark sunken spots on fruits and leaves.',
                    'causes' => 'Infection by Colletotrichum fungi.',
                    'prevention' => 'Prune infected parts and improve air circulation.',
                ],
                [
                    'name' => 'Tomato Yellow Leaf Curl',
                    'scientific_name' => 'Tomato yellow leaf curl virus',
                    'category' => 'Viral',
                    'severity' => 'high',
                    'description' => 'A viral disease affecting tomato plants.',
                    'symptoms' => 'Yellowing, upward leaf curling and stunted growth.',
                    'causes' => 'Transmission of the virus by whiteflies.',
                    'prevention' => 'Control whiteflies and use resistant varieties.',
                ],
            ];

            $diseaseModels = [];

            foreach ($diseaseData as $data) {
                $diseaseModels[$data['name']] = Disease::updateOrCreate(
                    ['name' => $data['name']],
                    [
                        'category_id' => $diseaseCategoryModels[$data['category']]->id,
                        'scientific_name' => $data['scientific_name'],
                        'description' => $data['description'],
                        'symptoms' => $data['symptoms'],
                        'causes' => $data['causes'],
                        'prevention' => $data['prevention'],
                        'severity' => $data['severity'],
                        'status' => 'active',
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Crop-Disease Relationships
            |--------------------------------------------------------------------------
            */

            $cropDiseaseMap = [
                'Rice' => [
                    'Rice Blast',
                    'Bacterial Leaf Blight',
                ],
                'Mango' => [
                    'Anthracnose',
                ],
                'Tomato' => [
                    'Tomato Yellow Leaf Curl',
                ],
            ];

            foreach ($cropDiseaseMap as $cropName => $diseaseNames) {
                foreach ($diseaseNames as $diseaseName) {
                    $cropModels[$cropName]
                        ->diseases()
                        ->syncWithoutDetaching([
                            $diseaseModels[$diseaseName]->id,
                        ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 8. Care Guides and Steps
            |--------------------------------------------------------------------------
            */

            $careGuideData = [
                'Rice Blast' => [
                    'title' => 'Rice Blast Management Guide',
                    'description' => 'Basic management practices for rice blast disease.',
                    'treatment_type' => 'prevention_and_management',
                    'estimated_duration' => '7-14 days',
                    'steps' => [
                        [
                            'title' => 'Inspect the field',
                            'instruction' => 'Check rice leaves regularly for diamond-shaped lesions.',
                        ],
                        [
                            'title' => 'Remove infected materials',
                            'instruction' => 'Remove heavily infected plant materials when appropriate.',
                        ],
                        [
                            'title' => 'Manage fertilizer',
                            'instruction' => 'Avoid excessive nitrogen fertilizer and maintain balanced nutrients.',
                        ],
                        [
                            'title' => 'Seek agricultural advice',
                            'instruction' => 'Consult a local agricultural specialist before applying any fungicide.',
                        ],
                    ],
                ],

                'Bacterial Leaf Blight' => [
                    'title' => 'Bacterial Leaf Blight Management Guide',
                    'description' => 'Basic prevention and management of bacterial leaf blight.',
                    'treatment_type' => 'prevention_and_management',
                    'estimated_duration' => '7-14 days',
                    'steps' => [
                        [
                            'title' => 'Monitor symptoms',
                            'instruction' => 'Inspect rice leaves for yellowing and drying along the edges.',
                        ],
                        [
                            'title' => 'Use healthy seeds',
                            'instruction' => 'Select healthy seeds and resistant rice varieties.',
                        ],
                        [
                            'title' => 'Maintain field hygiene',
                            'instruction' => 'Remove infected crop residues and manage weeds.',
                        ],
                    ],
                ],

                'Anthracnose' => [
                    'title' => 'Mango Anthracnose Management Guide',
                    'description' => 'Basic practices for reducing anthracnose in mango crops.',
                    'treatment_type' => 'prevention_and_management',
                    'estimated_duration' => '7-14 days',
                    'steps' => [
                        [
                            'title' => 'Inspect fruits and leaves',
                            'instruction' => 'Look for dark spots on mango fruits and leaves.',
                        ],
                        [
                            'title' => 'Prune infected parts',
                            'instruction' => 'Remove infected plant parts and dispose of them safely.',
                        ],
                        [
                            'title' => 'Improve air circulation',
                            'instruction' => 'Prune trees appropriately to reduce excessive moisture.',
                        ],
                    ],
                ],
            ];

            foreach ($careGuideData as $diseaseName => $data) {
                $guide = CareGuide::updateOrCreate(
                    [
                        'disease_id' => $diseaseModels[$diseaseName]->id,
                        'title' => $data['title'],
                    ],
                    [
                        'description' => $data['description'],
                        'treatment_type' => $data['treatment_type'],
                        'estimated_duration' => $data['estimated_duration'],
                    ]
                );

                foreach ($data['steps'] as $index => $step) {
                    CareGuideStep::updateOrCreate(
                        [
                            'care_guide_id' => $guide->id,
                            'step_number' => $index + 1,
                        ],
                        [
                            'title' => $step['title'],
                            'instruction' => $step['instruction'],
                        ]
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Quiz
            |--------------------------------------------------------------------------
            */

            $quiz = Quiz::updateOrCreate(
                ['title' => 'Plant Disease Basics'],
                [
                    'description' => 'Test your knowledge about crops and plant diseases.',
                    'difficulty' => 'easy',
                    'status' => 'published',
                    'time_limit' => 10,
                    'passing_score' => 60,
                ]
            );

            $questions = [
                [
                    'question' => 'Which disease commonly affects rice plants?',
                    'options' => [
                        ['Rice Blast', true],
                        ['Anthracnose', false],
                        ['Tomato Yellow Leaf Curl', false],
                        ['Powdery Mildew', false],
                    ],
                ],
                [
                    'question' => 'What causes Rice Blast disease?',
                    'options' => [
                        ['Fungus', true],
                        ['Bacteria', false],
                        ['Virus', false],
                        ['Nutrient deficiency', false],
                    ],
                ],
                [
                    'question' => 'Which insect transmits Tomato Yellow Leaf Curl Virus?',
                    'options' => [
                        ['Whitefly', true],
                        ['Earthworm', false],
                        ['Honeybee', false],
                        ['Butterfly', false],
                    ],
                ],
                [
                    'question' => 'What is one way to prevent the spread of plant diseases?',
                    'options' => [
                        ['Maintain field hygiene', true],
                        ['Ignore infected plants', false],
                        ['Use excessive fertilizer', false],
                        ['Keep infected crop residues', false],
                    ],
                ],
                [
                    'question' => 'Which scientific name is associated with mango?',
                    'options' => [
                        ['Mangifera indica', true],
                        ['Oryza sativa', false],
                        ['Solanum lycopersicum', false],
                        ['Capsicum annuum', false],
                    ],
                ],
            ];

            foreach ($questions as $index => $questionData) {
                $question = QuizQuestion::updateOrCreate(
                    [
                        'quiz_id' => $quiz->id,
                        'question_order' => $index + 1,
                    ],
                    [
                        'question_text' => $questionData['question'],
                        'question_type' => 'single_choice',
                        'points' => 1,
                    ]
                );

                foreach ($questionData['options'] as $optionIndex => $optionData) {
                    QuizOption::updateOrCreate(
                        [
                            'question_id' => $question->id,
                            'option_order' => $optionIndex + 1,
                        ],
                        [
                            'option_text' => $optionData[0],
                            'is_correct' => $optionData[1],
                        ]
                    );
                }
            }
        });

        $this->command?->info('Kasikor-AI sample data seeded successfully!');
    }
}
