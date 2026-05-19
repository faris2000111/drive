<?php

namespace Database\Seeders;

use App\Models\AdminMenu;
use App\Models\MenuSection;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DriveMenuSeeder extends Seeder
{
    public function run(): void
    {
        $overview = MenuSection::where('name', 'Overview')->first();

        if (! $overview || AdminMenu::where('slug', 'drive')->exists()) {
            $this->command->info('Drive menu already exists or Overview section not found.');
            return;
        }

        $menu = AdminMenu::create([
            'label' => 'Drive',
            'slug' => 'drive',
            'icon' => 'fa-hard-drive',
            'icon_gradient' => 'info',
            'route_name' => 'admin.drive.index',
            'section_id' => $overview->id,
            'order' => 2,
            'is_system' => true,
        ]);

        // Assign to all superadmin roles
        Role::where('is_superadmin', true)->get()->each(function ($role) use ($menu) {
            $role->menus()->syncWithoutDetaching([$menu->id]);
        });

        $this->command->info('Drive menu created and assigned to superadmin roles.');
    }
}
