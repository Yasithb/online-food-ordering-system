<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FoodItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    /** Categories and food items with realistic prices in LKR. */
    private const MENU = [
        'Rice and Biryani' => [
            'description' => 'Fragrant rice dishes and richly spiced biryani, cooked fresh to order.',
            'items' => [
                ['Chicken Fried Rice', 'Wok-fried basmati rice with tender chicken, egg, carrot, leeks and a dash of soy sauce.', 950],
                ['Chicken Biryani', 'Aromatic basmati rice layered with spiced chicken, served with raita, boiled egg and malay pickle.', 1450],
                ['Vegetable Fried Rice', 'Light and colourful fried rice with garden vegetables, spring onion and garlic.', 750],
                ['Seafood Nasi Goreng', 'Spicy Indonesian-style fried rice with prawns and cuttlefish, topped with a fried egg.', 1350, false],
            ],
        ],
        'Kottu' => [
            'description' => 'Sri Lanka\'s favourite street food - chopped godamba roti tossed on a hot griddle.',
            'items' => [
                ['Chicken Kottu', 'Chopped roti stir-fried with chicken curry, egg, vegetables and aromatic spices.', 1100],
                ['Cheese Kottu', 'Creamy chicken kottu loaded with melted cheese - rich, gooey and irresistible.', 1350],
                ['Vegetable Kottu', 'Roti chopped with fresh vegetables, egg and a mild curry gravy.', 850],
            ],
        ],
        'Burgers' => [
            'description' => 'Juicy burgers in toasted buns, served with crispy fries.',
            'items' => [
                ['Chicken Burger', 'Crispy fried chicken fillet with lettuce, tomato and house mayo in a toasted sesame bun.', 890],
                ['Beef Cheese Burger', 'Flame-grilled beef patty with cheddar, caramelised onion, pickles and smoky sauce.', 1250],
                ['Crispy Veggie Burger', 'Golden vegetable patty with coleslaw and sweet chilli sauce.', 750],
            ],
        ],
        'Pizza' => [
            'description' => 'Hand-stretched pizzas baked until golden with generous toppings.',
            'items' => [
                ['Chicken Pizza', 'Roasted chicken, bell peppers, onion and mozzarella on a tangy tomato base (medium).', 2200],
                ['Margherita Pizza', 'The classic - tomato sauce, mozzarella and basil (medium).', 1800],
                ['Devilled Sausage Pizza', 'Spicy devilled chicken sausages, onion, capsicum and extra cheese (medium).', 2400],
            ],
        ],
        'Beverages' => [
            'description' => 'Freshly made juices, shakes and chilled drinks.',
            'items' => [
                ['Fresh Orange Juice', 'Freshly squeezed oranges, served chilled with no added sugar.', 450],
                ['Iced Milo', 'Sri Lanka\'s favourite chocolate malt drink, blended with ice.', 400],
                ['Mango Lassi', 'Thick yoghurt drink blended with ripe mango and a hint of cardamom.', 550],
                ['Faluda', 'Rose syrup milk with basil seeds, jelly and a scoop of vanilla ice cream.', 500],
            ],
        ],
        'Desserts' => [
            'description' => 'Sweet treats to finish your meal.',
            'items' => [
                ['Chocolate Cake', 'A rich, moist slice of chocolate fudge cake with dark chocolate ganache.', 650],
                ['Watalappan', 'Traditional coconut custard pudding with jaggery, cardamom and cashew.', 400],
                ['Chocolate Biscuit Pudding', 'Layers of Marie biscuit and silky chocolate cream, served chilled.', 550],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::MENU as $categoryName => $data) {
            $category = Category::updateOrCreate(
                ['category_name' => $categoryName],
                ['description' => $data['description']]
            );

            foreach ($data['items'] as $item) {
                [$name, $description, $price] = $item;

                FoodItem::withTrashed()->updateOrCreate(
                    ['name' => $name],
                    [
                        'category_id' => $category->id,
                        'description' => $description,
                        'price' => $price,
                        'image' => 'images/foods/'.Str::slug($name).'.svg',
                        'availability' => $item[3] ?? true,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }
}
