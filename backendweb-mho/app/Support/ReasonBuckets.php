<?php

namespace App\Support;

/**
 * Chief-complaint taxonomy for `appointments.reason_for_visit`.
 *
 * That column is a free-text box, so patients phrase the same visit in many
 * ways ("fever", "hilanat", "on and off fever since yesterday"). Two features
 * need to agree on what those phrases mean:
 *
 *  - the Reason for Visit card in the admin Statistics page, which ranks the
 *    reasons, and
 *  - the autocomplete on the three entry forms, which offers these labels while
 *    the reason is being typed.
 *
 * Both read this class, so a keyword added here changes the ranking and the
 * suggestions together and they cannot drift apart.
 *
 * Matching rules for `bucket()`:
 * - The reason is normalised first (see BlindIndex::normalize), then tested
 *   against the keywords as WHOLE words, so "ear" never matches "heart".
 * - The first bucket with a hit wins, which is why the list is ordered
 *   most-specific first: a generic catch-all such as "check up" must never sit
 *   above a symptom, or "fever check up" would be filed as a consultation.
 * - A reason matching nothing belongs to no bucket; the caller decides how to
 *   report it (the Statistics card counts those as "Other").
 *
 * Bisaya/Tagalog equivalents sit alongside the English terms because both are
 * entered in practice. Add keywords here as real data shows up - this list is
 * the only thing that needs to change.
 */
class ReasonBuckets
{
    /**
     * Ordered most-specific → most-generic. Every label is itself a valid
     * answer: each contains at least one of its own keywords, so accepting a
     * suggestion always re-buckets to the same place the user picked.
     */
    private const BUCKETS = [
        'Fever' => ['fever', 'feverish', 'hilanat', 'lagnat', 'temperature'],
        'Cough / Colds / Flu' => ['cough', 'coughs', 'colds', 'cold', 'ubo', 'sipon', 'flu', 'influenza'],
        'Respiratory / Asthma' => ['asthma', 'hubak', 'wheeze', 'wheezing', 'breathing', 'shortness of breath', 'hikap'],
        'Headache / Dizziness' => ['headache', 'headaches', 'ulo', 'sakit ulo', 'dizzy', 'dizziness', 'vertigo', 'hilo', 'kalipong'],
        'Stomach / Abdominal' => ['stomach', 'stomachache', 'abdominal', 'tiyan', 'sakit tiyan', 'diarrhea', 'kalibanga', 'vomiting', 'pagsuka', 'suka', 'constipation'],
        'Body / Joint / Back Pain' => ['body pain', 'body ache', 'malaise', 'muscle', 'joint', 'joints', 'arthritis', 'back pain', 'sakit likod', 'sakit lawas'],
        'Hypertension / BP' => ['hypertension', 'high blood', 'blood pressure', 'bp', 'presyon'],
        'Diabetes / Blood Sugar' => ['diabetes', 'diabetic', 'sugar', 'glucose'],
        'Prenatal / Maternal' => ['prenatal', 'pregnancy', 'pregnant', 'buntis', 'obstetric'],
        'Child Care / Immunization' => ['immunization', 'vaccine', 'vaccination', 'bakuna', 'pedia', 'pediatric', 'newborn', 'infant'],
        'Wound / Injury' => ['wound', 'wounds', 'injury', 'injuries', 'laceration', 'cut', 'sugat', 'sprain', 'fracture', 'bruise', 'pangagud'],
        'Skin Condition' => ['rash', 'rashes', 'skin', 'itch', 'itchy', 'itching', 'allergy', 'allergic', 'pantal', 'nuka', 'sakit panit'],
        'Eye Condition' => ['eye', 'eyes', 'mata', 'sore eyes', 'blurred vision', 'sakit mata'],
        'Ear / Nose / Throat' => ['ear', 'ears', 'earache', 'sore throat', 'tonsil', 'tonsillitis', 'sakit tutunlan'],
        'Dental' => ['dental', 'tooth', 'toothache', 'teeth', 'gums', 'ngipon'],
        'Urinary / Kidney' => ['urinary', 'urination', 'uti', 'kidney', 'ihi', 'sakit ihi'],
        'Mental Health' => ['mental', 'anxiety', 'depression', 'stress', 'insomnia'],
        'Check-up / Consultation' => ['checkup', 'check up', 'consult', 'consultation', 'follow up', 'followup', 'medical certificate', 'certificate', 'clearance', 'requirement'],
    ];

    /**
     * The bucket a free-text reason belongs to, or null when nothing matches.
     */
    public static function bucket(?string $reason): ?string
    {
        $normalized = BlindIndex::normalize((string) $reason);
        if ($normalized === '') {
            return null;
        }

        // Space-padded so a keyword can only match on word boundaries.
        $needle = ' ' . $normalized . ' ';

        foreach (self::BUCKETS as $bucket => $keywords) {
            foreach ($keywords as $keyword) {
                if (PiiSearch::contains($needle, ' ' . $keyword . ' ')) {
                    return $bucket;
                }
            }
        }

        return null;
    }

    /**
     * Labels in taxonomy order, for callers that only need the names.
     *
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_keys(self::BUCKETS);
    }

    /**
     * Label + keywords, for the entry-form autocomplete. The keywords are sent
     * too (not just the labels) so typing a Bisaya term such as "hil" can still
     * surface "Fever".
     *
     * @return list<array{label: string, keywords: list<string>}>
     */
    public static function suggestions(): array
    {
        $suggestions = [];

        foreach (self::BUCKETS as $label => $keywords) {
            $suggestions[] = [
                'label' => $label,
                'keywords' => array_values($keywords),
            ];
        }

        return $suggestions;
    }
}
