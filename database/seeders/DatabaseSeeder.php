<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Semestre;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Conta Administrador
        User::forceCreate([
            'name' => 'Administrateur',
            'email' => 'admin@gradeflow.com',
            'password' => 'password',
            'role' => Role::Admin,
            'email_verified_at' => now(),
        ]);

        // 2. Níveis (Niveaux)
        $n1 = Niveau::create(['nom' => '1ère année', 'ordre' => 1, 'is_active' => true]);
        $n2 = Niveau::create(['nom' => '2ème année', 'ordre' => 2, 'is_active' => true]);
        Niveau::create(['nom' => 'Licence', 'ordre' => 3, 'is_active' => true]);
        Niveau::create(['nom' => 'Master', 'ordre' => 4, 'is_active' => true]);

        // 3. Filières
        $gi = Filiere::create(['code' => 'GI', 'nom' => 'Génie Informatique', 'is_active' => true]);
        Filiere::create(['code' => 'DAI', 'nom' => "Développement d'Applications Informatiques", 'is_active' => true]);

        // 4. Semestres (2026-2027)
        $s1 = Semestre::create([
            'annee_scolaire' => '2026-2027',
            'libelle' => 'S1',
            'debut' => '2026-09-15',
            'fin' => '2027-01-31',
        ]);

        Semestre::create([
            'annee_scolaire' => '2026-2027',
            'libelle' => 'S2',
            'debut' => '2027-02-01',
            'fin' => '2027-06-30',
        ]);

        // 5. Matières (GI - 2ème année)
        $m1 = Matiere::create([
            'filiere_id' => $gi->id,
            'niveau_id' => $n2->id,
            'nom' => 'Développement Web Laravel',
            'coefficient' => 3.0,
            'is_active' => true,
        ]);

        $m2 = Matiere::create([
            'filiere_id' => $gi->id,
            'niveau_id' => $n2->id,
            'nom' => 'Bases de Données Avancées',
            'coefficient' => 2.0,
            'is_active' => true,
        ]);

        $m3 = Matiere::create([
            'filiere_id' => $gi->id,
            'niveau_id' => $n2->id,
            'nom' => 'Anglais Technique',
            'coefficient' => 1.0,
            'is_active' => true,
        ]);

        // 6. Conta e ficha do estudante de teste
        $userEtudiant = User::forceCreate([
            'name' => 'Mamadou Diallo',
            'email' => 'etudiant@gradeflow.com',
            'password' => 'password',
            'role' => Role::Etudiant,
            'email_verified_at' => now(),
        ]);

        $etudiant = Etudiant::create([
            'user_id' => $userEtudiant->id,
            'matricule' => 'EST-2026-001',
            'nom' => 'Diallo',
            'prenom' => 'Mamadou',
            'sexe' => 'M',
            'is_active' => true,
        ]);

        // 7. Inscrição do estudante
        Inscription::create([
            'etudiant_id' => $etudiant->id,
            'filiere_id' => $gi->id,
            'niveau_id' => $n2->id,
            'annee_scolaire' => '2026-2027',
            'is_active' => true,
        ]);

        // 8. Notas de exemplo no S1
        Note::create([
            'etudiant_id' => $etudiant->id,
            'matiere_id' => $m1->id,
            'semestre_id' => $s1->id,
            'valeur' => 15.50,
            'observation' => 'Très bon travail',
        ]);

        Note::create([
            'etudiant_id' => $etudiant->id,
            'matiere_id' => $m2->id,
            'semestre_id' => $s1->id,
            'valeur' => 13.00,
            'observation' => 'Bien',
        ]);

        Note::create([
            'etudiant_id' => $etudiant->id,
            'matiere_id' => $m3->id,
            'semestre_id' => $s1->id,
            'valeur' => 14.00,
            'observation' => 'Assez bien',
        ]);
    }
}
