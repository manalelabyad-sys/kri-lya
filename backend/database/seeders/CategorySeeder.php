<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Catégories d'objets (CDC 13.2 – « Liste des catégories d'objets
 * et des objets interdits » à valider avec l'encadrante).
 *
 * Les objets interdits (armes, produits illicites, etc.) ne sont pas
 * proposés ici : ils sont simplement absents de la liste autorisée.
 */
class CategorySeeder extends Seeder
{
    /**
     * @var list<array{name: string, slug: string, icon: string, description: string}>
     */
    private const CATEGORIES = [
        ['name' => 'Bricolage', 'slug' => 'bricolage', 'icon' => 'drill',
         'description' => 'Perceuses, outillage électrique, échafaudage.'],
        ['name' => 'Électronique', 'slug' => 'electronique', 'icon' => 'tv',
         'description' => 'Téléviseurs, appareils photo, enceintes, laptops.'],
        ['name' => 'Sport', 'slug' => 'sport', 'icon' => 'bike',
         'description' => 'Vélos, trottinettes, matériel de camping et de montagne.'],
        ['name' => 'Maison', 'slug' => 'maison', 'icon' => 'home',
         'description' => 'Meubles, machines à café, petit électroménager.'],
        ['name' => 'Jardin', 'slug' => 'jardin', 'icon' => 'leaf',
         'description' => 'Tondeuses, taille-haies, matériel d\'arrosage.'],
        ['name' => 'Événement', 'slug' => 'evenement', 'icon' => 'party',
         'description' => 'Tables, chaises, sonorisation, décoration.'],
        ['name' => 'Auto', 'slug' => 'auto', 'icon' => 'car',
         'description' => 'Prises de courant auto, valises, accessoires.'],
        ['name' => 'Enfants', 'slug' => 'enfants', 'icon' => 'baby',
         'description' => 'Poussettes, chaises hautes, jeux et jouets.'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $position => $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category + ['position' => $position],
            );
        }
    }
}
