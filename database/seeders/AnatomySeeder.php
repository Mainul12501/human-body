<?php

namespace Database\Seeders;

use App\Models\AnatomicalStructure;
use App\Models\AnatomicalSystem;
use Illuminate\Database\Seeder;

class AnatomySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $systems = collect([
            ['slug' => 'skeletal', 'name' => 'Skeletal system', 'description' => 'Bones that support and protect the body.', 'color' => '#e8dfca', 'display_order' => 10],
            ['slug' => 'nervous', 'name' => 'Nervous system', 'description' => 'Structures that receive, process, and transmit signals.', 'color' => '#f2c94c', 'display_order' => 20],
            ['slug' => 'cardiovascular', 'name' => 'Cardiovascular system', 'description' => 'The heart and vessels that circulate blood.', 'color' => '#d95b72', 'display_order' => 30],
            ['slug' => 'respiratory', 'name' => 'Respiratory system', 'description' => 'Structures responsible for ventilation and gas exchange.', 'color' => '#7cb7c9', 'display_order' => 40],
            ['slug' => 'digestive', 'name' => 'Digestive system', 'description' => 'Organs that process food and absorb nutrients.', 'color' => '#b78354', 'display_order' => 50],
        ])->mapWithKeys(function (array $attributes): array {
            $system = AnatomicalSystem::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                [...$attributes, 'is_published' => true],
            );

            return [$system->slug => $system];
        });

        $structures = [
            ['system' => 'skeletal', 'slug' => 'skull', 'name' => 'Skull', 'latin_name' => 'Cranium', 'region' => 'head', 'type' => 'bone', 'color' => '#e8dfca', 'overview' => 'The skull is the bony framework of the head. It protects the brain and supports the structures of the face.', 'function' => 'Protects the brain and provides attachment sites for facial and neck muscles.'],
            ['system' => 'skeletal', 'slug' => 'vertebral-column', 'name' => 'Vertebral column', 'latin_name' => 'Columna vertebralis', 'region' => 'trunk', 'type' => 'bone', 'color' => '#e8dfca', 'overview' => 'The vertebral column is a segmented axial structure extending from the skull to the pelvis.', 'function' => 'Supports the trunk, protects the spinal cord, and permits controlled movement.'],
            ['system' => 'skeletal', 'slug' => 'rib-cage', 'name' => 'Rib cage', 'latin_name' => 'Cavea thoracis', 'region' => 'thorax', 'type' => 'bone', 'color' => '#e8dfca', 'overview' => 'The rib cage is formed by the ribs, thoracic vertebrae, and sternum.', 'function' => 'Protects thoracic organs and participates in breathing mechanics.'],
            ['system' => 'skeletal', 'slug' => 'left-humerus', 'name' => 'Left humerus', 'latin_name' => 'Humerus sinister', 'region' => 'left upper limb', 'type' => 'bone', 'laterality' => 'left', 'color' => '#e8dfca', 'overview' => 'The humerus is the long bone of the upper arm.', 'function' => 'Transfers forces between the shoulder and elbow and provides muscle attachment.'],
            ['system' => 'skeletal', 'slug' => 'right-humerus', 'name' => 'Right humerus', 'latin_name' => 'Humerus dexter', 'region' => 'right upper limb', 'type' => 'bone', 'laterality' => 'right', 'color' => '#e8dfca', 'overview' => 'The humerus is the long bone of the upper arm.', 'function' => 'Transfers forces between the shoulder and elbow and provides muscle attachment.'],
            ['system' => 'skeletal', 'slug' => 'left-femur', 'name' => 'Left femur', 'latin_name' => 'Femur sinistrum', 'region' => 'left lower limb', 'type' => 'bone', 'laterality' => 'left', 'color' => '#e8dfca', 'overview' => 'The femur is the long bone of the thigh and the longest bone in the human body.', 'function' => 'Bears weight and connects the hip to the knee.'],
            ['system' => 'skeletal', 'slug' => 'right-femur', 'name' => 'Right femur', 'latin_name' => 'Femur dextrum', 'region' => 'right lower limb', 'type' => 'bone', 'laterality' => 'right', 'color' => '#e8dfca', 'overview' => 'The femur is the long bone of the thigh and the longest bone in the human body.', 'function' => 'Bears weight and connects the hip to the knee.'],
            ['system' => 'nervous', 'slug' => 'brain', 'name' => 'Brain', 'latin_name' => 'Encephalon', 'region' => 'head', 'type' => 'organ', 'color' => '#f2c4b7', 'overview' => 'The brain is the central organ of the nervous system and is housed within the cranial cavity.', 'function' => 'Integrates sensory information and coordinates cognition, movement, autonomic activity, and behavior.'],
            ['system' => 'cardiovascular', 'slug' => 'heart', 'name' => 'Heart', 'latin_name' => 'Cor', 'region' => 'thorax', 'type' => 'organ', 'color' => '#b82745', 'overview' => 'The heart is a muscular organ in the middle mediastinum between the lungs.', 'function' => 'Generates pressure to move blood through pulmonary and systemic circulation.'],
            ['system' => 'cardiovascular', 'slug' => 'aorta', 'name' => 'Aorta', 'latin_name' => 'Aorta', 'region' => 'thorax and abdomen', 'type' => 'artery', 'color' => '#cf3454', 'overview' => 'The aorta is the main systemic artery arising from the left ventricle.', 'function' => 'Distributes oxygenated blood from the heart to systemic arterial branches.'],
            ['system' => 'respiratory', 'slug' => 'left-lung', 'name' => 'Left lung', 'latin_name' => 'Pulmo sinister', 'region' => 'left thorax', 'type' => 'organ', 'laterality' => 'left', 'color' => '#75aebe', 'overview' => 'The left lung occupies the left pleural cavity and is divided into superior and inferior lobes.', 'function' => 'Supports gas exchange between inhaled air and pulmonary blood.'],
            ['system' => 'respiratory', 'slug' => 'right-lung', 'name' => 'Right lung', 'latin_name' => 'Pulmo dexter', 'region' => 'right thorax', 'type' => 'organ', 'laterality' => 'right', 'color' => '#75aebe', 'overview' => 'The right lung occupies the right pleural cavity and is divided into superior, middle, and inferior lobes.', 'function' => 'Supports gas exchange between inhaled air and pulmonary blood.'],
            ['system' => 'digestive', 'slug' => 'liver', 'name' => 'Liver', 'latin_name' => 'Hepar', 'region' => 'right upper abdomen', 'type' => 'organ', 'color' => '#7d3e2c', 'overview' => 'The liver is a large glandular organ located mainly beneath the right side of the diaphragm.', 'function' => 'Processes nutrients, produces bile, synthesizes plasma proteins, and contributes to detoxification.'],
            ['system' => 'digestive', 'slug' => 'stomach', 'name' => 'Stomach', 'latin_name' => 'Gaster', 'region' => 'left upper abdomen', 'type' => 'organ', 'color' => '#c77f75', 'overview' => 'The stomach is a muscular, expandable part of the gastrointestinal tract between the esophagus and small intestine.', 'function' => 'Stores food and begins mechanical and chemical digestion.'],
        ];

        foreach ($structures as $structure) {
            AnatomicalStructure::query()->updateOrCreate(
                ['slug' => $structure['slug']],
                [
                    'anatomical_system_id' => $systems[$structure['system']]->id,
                    'name' => $structure['name'],
                    'latin_name' => $structure['latin_name'],
                    'body_region' => $structure['region'],
                    'structure_type' => $structure['type'],
                    'laterality' => $structure['laterality'] ?? null,
                    'mesh_key' => $structure['slug'],
                    'color' => $structure['color'],
                    'overview' => $structure['overview'],
                    'function' => $structure['function'],
                    'is_placeholder' => true,
                    'review_status' => 'approved',
                    'published_at' => now(),
                ],
            );
        }
    }
}
