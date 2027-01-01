{{-- Modelo HTML/CSS em A4 retrato compatível com barryvdh/laravel-dompdf (sem recursos externos) --}}
@php
    $nomComplet = trim("{$etudiant->prenom} {$etudiant->nom}");
    $qtdSemCoeff = (int) ($notesSansCoefficient ?? 0);
    // Usa $estOfficiel do controller se existir; caso contrário verifica se quem pediu é administrador
    $estOfficiel = (bool) ($estOfficiel ?? auth()->user()?->isAdmin());

    // Usa $totalPoints vindo do controller quando disponível; caso contrário calcula como fallback
    $totalPoints = isset($totalPoints)
        ? (float) $totalPoints
        : $notes->reduce(function (float $carry, $note): float {
            $coeff = (float) ($note->matiere?->coefficient ?? 0);

            if ($coeff <= 0) {
                return $carry;
            }

            $valeur = max(0.0, min(20.0, (float) $note->valeur));

            return $carry + ($valeur * $coeff);
        }, 0.0);

    /*
     * EMBLEMA (DESATIVADO): guarda public/images/logo.png e apaga /* e *\/ para ativar.
     * $logoPath = public_path('images/logo.png');
     * $logoDataUri = is_file($logoPath)
     *     ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
     *     : null;
     */
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletin — {{ $etudiant->matricule }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #1e3a8a;
        }
        .subtitle {
            font-size: 12px;
            color: #475569;
            margin-top: 2px;
        }
        .info-table,
        .notes-table,
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table {
            table-layout: fixed;
            margin-bottom: 18px;
        }
        .info-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .notice {
            padding: 7px 9px;
            margin-bottom: 14px;
            border: 1px solid #f59e0b;
            background-color: #fef3c7;
            font-size: 10px;
        }
        .notes-table {
            table-layout: fixed;
            margin-bottom: 18px;
        }
        .notes-table thead {
            display: table-header-group;
        }
        .notes-table tr,
        .summary-table {
            page-break-inside: avoid;
        }
        .notes-table th,
        .notes-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .notes-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            text-align: left;
            font-size: 10px;
        }
        .col-matiere { width: 30%; }
        .col-coeff   { width: 15%; }
        .col-note    { width: 12%; }
        .col-points  { width: 12%; }
        .col-obs     { width: 31%; }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .nowrap {
            white-space: nowrap;
        }
        .summary-table {
            width: 55%;
            margin-left: auto;
        }
        .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .summary-label {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 45%;
            vertical-align: top;
            text-align: center;
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            height: 78px;
        }
        .student-copy-notice {
            margin-top: 22px;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            font-size: 9.5px;
            color: #475569;
        }
        .footer {
            margin-top: 24px;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    {{-- Cabeçalho institucional do boletim --}}
    <div class="header">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                {{--
                @if (! empty($logoDataUri))
                    <td style="width: 64px; vertical-align: middle;">
                        <img src="{{ $logoDataUri }}"
                             alt="Logo"
                             style="width: 54px; height: auto; display: block;">
                    </td>
                @endif
                --}}
                <td style="vertical-align: middle;">
                    <div class="brand">GradeFlow</div>
                    <div class="subtitle">
                        {{ $estOfficiel ? 'Relevé officiel de notes' : 'Relevé de notes (copie informative)' }}
                        @if ($semestre)
                            — {{ $semestre->annee_scolaire }} ({{ $semestre->libelle }})
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Identificação do estudante e inscrição correspondente ao ano letivo do semestre --}}
    <table class="info-table">
        <tr>
            <td><strong>Étudiant :</strong> {{ $nomComplet }}</td>
            <td><strong>Matricule :</strong> {{ $etudiant->matricule }}</td>
        </tr>
        <tr>
            <td>
                <strong>Filière :</strong>
                @if ($inscription?->filiere)
                    {{ $inscription->filiere->code }} — {{ $inscription->filiere->nom }}
                @else
                    —
                @endif
            </td>
            <td><strong>Niveau :</strong> {{ $inscription?->niveau?->nom ?? '—' }}</td>
        </tr>
    </table>

    {{-- Aviso caso existam notas sem coeficiente válido excluídas da média --}}
    @if ($qtdSemCoeff > 0)
        <div class="notice">
            {{ $qtdSemCoeff }} {{ $qtdSemCoeff > 1 ? 'notes' : 'note' }} sans coefficient valide
            {{ $qtdSemCoeff > 1 ? "n'ont" : "n'a" }} pas été {{ $qtdSemCoeff > 1 ? 'incluses' : 'incluse' }}
            dans le calcul de la moyenne.
        </div>
    @endif

    {{-- Tabela de disciplinas, coeficientes, notas (limitadas a 0–20) e pontos ponderados --}}
    <table class="notes-table">
        <thead>
            <tr>
                <th class="col-matiere">Matière</th>
                <th class="col-coeff text-right nowrap">Coefficient</th>
                <th class="col-note text-right nowrap">Note / 20</th>
                <th class="col-points text-right nowrap">Points</th>
                <th class="col-obs">Observation</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($notes as $note)
                @php
                    $coeff = (float) ($note->matiere?->coefficient ?? 0);
                    $valeur = max(0.0, min(20.0, (float) $note->valeur));
                @endphp
                <tr>
                    <td>{{ $note->matiere?->nom ?? '—' }}</td>
                    <td class="text-right nowrap">
                        {{ $coeff > 0 ? number_format($coeff, 1, ',', ' ') : '—' }}
                    </td>
                    <td class="text-right nowrap">{{ number_format($valeur, 2, ',', ' ') }}</td>
                    <td class="text-right nowrap">
                        {{ $coeff > 0 ? number_format($valeur * $coeff, 2, ',', ' ') : '—' }}
                    </td>
                    <td>{{ $note->observation ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Aucune note enregistrée pour cette période.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Quadro resumo da média ponderada (float|null) e menção final --}}
    <table class="summary-table">
        <tr>
            <td class="summary-label">Total des coefficients</td>
            <td class="text-right nowrap">{{ number_format((float) $totalCoeffs, 1, ',', ' ') }}</td>
        </tr>
        <tr>
            <td class="summary-label">Total des points</td>
            <td class="text-right nowrap">{{ number_format($totalPoints, 2, ',', ' ') }}</td>
        </tr>
        <tr>
            <td class="summary-label">Moyenne générale</td>
            <td class="text-right nowrap">
                <strong>
                    {{ $moyenne !== null ? number_format($moyenne, 2, ',', ' ').' / 20' : '—' }}
                </strong>
            </td>
        </tr>
        <tr>
            <td class="summary-label">Décision / Mention</td>
            <td class="text-right"><strong>{{ $mention }}</strong></td>
        </tr>
    </table>

    {{-- Via oficial (Admin) inclui espaço para assinatura e carimbo; cópia do estudante traz aviso --}}
    @if ($estOfficiel)
        <table class="signature-table">
            <tr>
                <td style="width: 55%; vertical-align: top; font-size: 10px; color: #334155;">
                    Fait à Oujda, le {{ now()->format('d/m/Y') }}.<br>
                    <span style="color: #64748b; font-size: 9px;">
                        Exemplaire administratif destiné à la signature et au cachet officiel.
                    </span>
                </td>
                <td class="signature-box">
                    <strong style="font-size: 10px;">Signature et cachet de la Direction</strong>
                </td>
            </tr>
        </table>
    @else
        <div class="student-copy-notice">
            <strong>Copie informative :</strong> ce document est mis à disposition pour consultation personnelle.
            Pour obtenir un relevé officiel signé et cacheté, veuillez vous adresser à l'administration.
        </div>
    @endif

    {{-- Rodapé comum com data e hora da geração do documento --}}
    <div class="footer">
        Document généré par GradeFlow le {{ now()->format('d/m/Y à H:i') }}.
    </div>
</body>
</html>
