<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera el archivo estático public/sitemap.xml para Google Search Console';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Generando sitemap estático...');
        $productos = Producto::aprobados()->latest('updated_at')->get();
        $xmlContent = view('sitemap', compact('productos'))->render();

        $destination = public_path('sitemap.xml');
        file_put_contents($destination, $xmlContent);

        $this->info("✓ Sitemap generado con éxito en: {$destination} (" . strlen($xmlContent) . " bytes)");
        return 0;
    }
}
