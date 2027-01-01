<?php

use App\Http\Controllers\BulletinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtudiantController;
use App\Http\Controllers\FiliereController;
use App\Http\Controllers\MatiereController;
use App\Http\Controllers\NiveauController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SemestreController;
use Illuminate\Support\Facades\Route;

// Compatível com php artisan route:cache; quem não tem sessão é enviado para /login pelo middleware 'auth'
Route::redirect('/', '/dashboard');

// Rotas que exigem utilizador autenticado e com e-mail verificado
Route::middleware(['auth', 'verified'])->group(function () {
    // Redireciona automaticamente: Admin vê o painel; Estudante vai para /mon-bulletin
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Área administrativa protegida pelo middleware 'admin' (prefixo /admin e nomes admin.*)
    Route::middleware('admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('filieres', FiliereController::class)->except(['show']);

            // Define explicitamente o parâmetro {niveau} para bater com edit(Niveau $niveau)
            Route::resource('niveaux', NiveauController::class)
                ->parameters(['niveaux' => 'niveau'])
                ->except(['show']);

            Route::resource('semestres', SemestreController::class)->except(['show']);
            Route::resource('matieres', MatiereController::class)->except(['show']);

            // Mantém a rota show porque EtudiantController::show() mostra o histórico de inscrições
            Route::resource('etudiants', EtudiantController::class);

            Route::resource('notes', NoteController::class)->except(['show']);
        });

    // Área privada do estudante autenticado (a verificação de acesso já está no BulletinController)
    Route::get('/mon-bulletin', [BulletinController::class, 'monBulletin'])
        ->name('etudiant.bulletin');

    // Download do boletim em PDF: whereNumber evita query em IDs inválidos e throttle limita a 30/min
    Route::get('/bulletin/{etudiant}/pdf', [BulletinController::class, 'telechargerPdf'])
        ->whereNumber('etudiant')
        ->middleware('throttle:30,1')
        ->name('bulletin.pdf');

    // Gestão de perfil padrão do Laravel Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
