<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

/**
 * Annonces de démonstration (interface + soutenance).
 * Les photos sont des images IA copiées dans storage/app/public/items.
 */
class DemoItemSeeder extends Seeder
{
    public function run(): void
    {
        if (Item::query()->count() > 1) {
            return; // déjà seedé
        }

        $items = [
            [
                'owner_id' => 1, 'category_id' => 1,
                'name' => 'Perceuse à frapper Bosch',
                'description' => 'Perceuse à frapper Bosch 750W, idéale pour le béton et le bois. Livrée avec 3 mèches et un coffret. Remise en main propre, testée avant départ.',
                'price_per_day' => 45, 'city' => 'Casablanca',
                'address' => 'Maârif, Casablanca',
                'photos' => ['items/objet-perceuse.jpg'],
                'accessories' => ['Coffret', '3 mèches', 'Poignée additionnelle'],
                'apparent_state' => 'Bon état, quelques rayures sur le coffret.',
                'serial_number' => 'GSB-750-RE',
                'deposit_amount' => 300,
            ],
            [
                'owner_id' => 1, 'category_id' => 2,
                'name' => 'Téléviseur Samsung 55" 4K',
                'description' => 'Téléviseur Samsung 55 pouces 4K UHD, idéal pour les événements, matchs ou déménagements. Télécommande, câble HDMI et pieds inclus.',
                'price_per_day' => 80, 'city' => 'Rabat',
                'address' => 'Agdal, Rabat',
                'photos' => ['items/objet-televiseur.jpg'],
                'accessories' => ['Télécommande', 'Câble HDMI', 'Pieds'],
                'apparent_state' => 'Comme neuf, aucun pixel mort.',
                'deposit_amount' => 500,
            ],
            [
                'owner_id' => 2, 'category_id' => 3,
                'name' => 'Vélo de ville équipable',
                'description' => 'Vélo de ville confortable, cadre aluminium, 7 vitesses. Parfait pour les trajets urbains ou une journée à la côte.',
                'price_per_day' => 35, 'city' => 'Marrakech',
                'address' => 'Guéliz, Marrakech',
                'photos' => ['items/objet-velo.jpg'],
                'accessories' => ['Cadenas', 'Antivol', 'Pompe'],
                'apparent_state' => 'Bon état, pneus récents.',
                'deposit_amount' => 200,
            ],
            [
                'owner_id' => 2, 'category_id' => 4,
                'name' => 'Trottinette électrique pliable',
                'description' => 'Trottinette électrique jusqu\'à 25 km d\'autonomie, pliable en 2 secondes. Chargeur inclus. Casque offert pour la location.',
                'price_per_day' => 60, 'city' => 'Casablanca',
                'address' => 'Bourgogne, Casablanca',
                'photos' => ['items/objet-trottinette.jpg'],
                'accessories' => ['Chargeur', 'Casque'],
                'apparent_state' => 'Rayures légères sur le guidon.',
                'deposit_amount' => 400,
            ],
            [
                'owner_id' => 1, 'category_id' => 5,
                'name' => 'Tente 4 personnes imperméable',
                'description' => 'Tente familiale 4 personnes, double paroi, étanche à 3000 mm. Montage en 10 minutes. Parfaite pour les week-ends à l\'Atlas.',
                'price_per_day' => 55, 'city' => 'Marrakech',
                'address' => 'Route de l\'Ourika, Marrakech',
                'photos' => ['items/objet-tente.jpg'],
                'accessories' => ['Piquets', 'Sacs de rangement', 'Toile de sol'],
                'apparent_state' => 'Très bon état, tissu intact.',
                'deposit_amount' => 250,
            ],
            [
                'owner_id' => 2, 'category_id' => 6,
                'name' => 'Machine à café expresso',
                'description' => 'Machine à café expresso 15 bars avec vapeur pour la mousse de lait. Idéale pour les événements et les fêtes. Bacs et filtres inclus.',
                'price_per_day' => 70, 'city' => 'Rabat',
                'address' => 'Hassan, Rabat',
                'photos' => ['items/objet-machine-cafe.jpg'],
                'accessories' => ['Bac à marc', 'Filtres', 'Lanceur de vapeur'],
                'apparent_state' => 'Propre, entretien à jour.',
                'deposit_amount' => 350,
            ],
            [
                'owner_id' => 1, 'category_id' => 7,
                'name' => 'Table pliable de banquet',
                'description' => 'Table pliable 180x90 cm, plateau PVC, charge 100 kg. Idéale pour les mariages, sorties et réunions de famille.',
                'price_per_day' => 30, 'city' => 'Tanger',
                'address' => 'Malabata, Tanger',
                'photos' => ['items/objet-table-pliante.jpg'],
                'accessories' => ['Housse de transport'],
                'apparent_state' => 'Bon état, pieds stables.',
                'deposit_amount' => 150,
            ],
            [
                'owner_id' => 2, 'category_id' => 8,
                'name' => 'Appareil photo argentique + objectif',
                'description' => 'Boîtier argentique 35 mm en parfait état de fonctionnement, avec 50 mm f/1.8. Film non fourni. Pour les passionnants et les événements.',
                'price_per_day' => 40, 'city' => 'Fès',
                'address' => 'Ville Nouvelle, Fès',
                'photos' => ['items/objet-appareil-photo.jpg'],
                'accessories' => ['Sangle', 'Bouchon d\'objectif'],
                'apparent_state' => 'Étui compris, quelques traces d\'usage.',
                'deposit_amount' => 300,
            ],
        ];

        foreach ($items as $data) {
            $data += [
                'conditions' => 'Remise en main propre. Retour propre, avec les accessoires listés.',
                'status' => 'published',
                'available_from' => now()->toDateString(),
            ];
            Item::create($data);
        }
    }
}
