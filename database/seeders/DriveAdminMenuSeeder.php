<?php

namespace Database\Seeders;

use App\Models\AdminMenu;
use App\Models\MenuSection;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DriveAdminMenuSeeder extends Seeder
{
    public function run(): void
    {
        $overview = MenuSection::where('name', 'Overview')->first();

        if (! $overview || AdminMenu::where('slug', 'drive-admin')->exists()) {
            $this->command->info('Drive Admin menu already exists or Overview section not found.');
            return;
        }

        $menu = AdminMenu::create([
            'label' => 'Drive Admin',
            'slug' => 'drive-admin',
            'icon' => 'fa-chart-pie',
            'icon_gradient' => 'info',
            'route_name' => 'admin.drive.admin-panel.index',
            'section_id' => $overview->id,
            'order' => 3,
            'is_system' => true,
        ]);

        // Assign to superadmin roles only
        Role::where('is_superadmin', true)->get()->each(function ($role) use ($menu) {
            $role->menus()->syncWithoutDetaching([$menu->id]);
        });

        $this->command->info('Drive Admin menu created and assigned to superadmin roles.');
    }
}
