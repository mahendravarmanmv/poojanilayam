<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The shloka and prayer line shown on a pooja's page, chosen from the pooja's name.
 * To change a text, edit it here; to cover another deity, add an entry (the first match wins).
 */
class PoojaDevotion
{
    /** Shown when no deity matches: a prayer for everyone's well-being. */
    private const DEFAULT = [
        'deity' => 'All other poojas',
        'shloka' => ['सर्वे भवन्तु सुखिनः सर्वे सन्तु निरामयाः ।', 'सर्वे भद्राणि पश्यन्तु मा कश्चिद् दुःखभाग्भवेत् ॥'],
        'prayer' => 'Come with folded hands and an open heart. Offer your prayer, and let peace fill your home.',
    ];

    private const DEITIES = [
        'ganesha' => [
            'words' => ['ganapat', 'ganapath', 'ganesh', 'vinayak'],
            'deity' => 'Lord Ganesha',
            'shloka' => ['वक्रतुण्ड महाकाय सूर्यकोटि समप्रभ ।', 'निर्विघ्नं कुरु मे देव सर्वकार्येषु सर्वदा ॥'],
            'prayer' => 'Bow before Lord Ganesha, the remover of obstacles. Place your worry at His feet, and begin again with His blessing.',
        ],
        'mrityunjaya' => [
            'words' => ['mrityunjay', 'mruthyunjay', 'mrutyunjay'],
            'deity' => 'Lord Shiva as Mrityunjaya',
            'shloka' => ['ॐ त्र्यम्बकं यजामहे सुगन्धिं पुष्टिवर्धनम् ।', 'उर्वारुकमिव बन्धनान्मृत्योर्मुक्षीय माऽमृतात् ॥'],
            'prayer' => 'Pray to Lord Shiva, who takes away fear. Ask Him to watch over the health and long life of those you love.',
        ],
        'hanuman' => [
            'words' => ['hanuman', 'anjaneya'],
            'deity' => 'Lord Hanuman',
            'shloka' => ['मनोजवं मारुततुल्यवेगं जितेन्द्रियं बुद्धिमतां वरिष्ठम् ।', 'वातात्मजं वानरयूथमुख्यं श्रीरामदूतं शरणं प्रपद्ये ॥'],
            'prayer' => 'Take refuge in Lord Hanuman. Ask Him for courage, strength and a devoted heart.',
        ],
        'satyanarayana' => [
            'words' => ['satyanarayan', 'sathyanarayan'],
            'deity' => 'Lord Satyanarayana',
            'shloka' => ['मङ्गलं भगवान् विष्णुर्मङ्गलं गरुडध्वजः ।', 'मङ्गलं पुण्डरीकाक्षो मङ्गलायतनो हरिः ॥'],
            'prayer' => 'Gather your family before Lord Satyanarayana. Thank Him for every blessing, and pray for harmony in your home.',
        ],
        'sudarshana' => [
            'words' => ['sudarshan', 'sudarsan'],
            'deity' => 'Lord Sudarshana',
            'shloka' => ['ॐ सुदर्शनाय विद्महे महाज्वालाय धीमहि ।', 'तन्नश्चक्रः प्रचोदयात् ॥'],
            'prayer' => 'Seek the shelter of Lord Vishnu’s divine chakra. Pray for protection, clarity and peace.',
        ],
        'navagraha' => [
            'words' => ['navagraha', 'nava graha'],
            'deity' => 'The Navagrahas',
            'shloka' => ['आदित्याय च सोमाय मङ्गलाय बुधाय च ।', 'गुरुशुक्रशनिभ्यश्च राहवे केतवे नमः ॥'],
            'prayer' => 'Bow to the nine Navagrahas. Pray for balance, steady progress and calm in every season of life.',
        ],
        'krishna' => [
            'words' => ['krishna', 'janmashtami'],
            'deity' => 'Lord Krishna',
            'shloka' => ['वसुदेवसुतं देवं कंसचाणूरमर्दनम् ।', 'देवकीपरमानन्दं कृष्णं वन्दे जगद्गुरुम् ॥'],
            'prayer' => 'Welcome Lord Krishna into your home. Let His love and joy fill every heart in your family.',
        ],
        'saraswati' => [
            'words' => ['saraswat', 'saraswath'],
            'deity' => 'Goddess Saraswati',
            'shloka' => ['सरस्वति नमस्तुभ्यं वरदे कामरूपिणि ।', 'विद्यारम्भं करिष्यामि सिद्धिर्भवतु मे सदा ॥'],
            'prayer' => 'Bow to Mother Saraswati. Pray for wisdom, learning and clear words for you and your children.',
        ],
        'lakshmi' => [
            'words' => ['lakshmi', 'laxmi', 'varalaxmi', 'kubera'],
            'deity' => 'Goddess Lakshmi',
            'shloka' => ['नमस्तेऽस्तु महामाये श्रीपीठे सुरपूजिते ।', 'शङ्खचक्रगदाहस्ते महालक्ष्मि नमोऽस्तु ते ॥'],
            'prayer' => 'Light a lamp for Mother Lakshmi. Invite Her grace, plenty and peace into your home.',
        ],
        'durga' => [
            'words' => ['durga', 'navaratri', 'chandi', 'devi '],
            'deity' => 'Goddess Durga',
            'shloka' => ['सर्वमङ्गलमाङ्गल्ये शिवे सर्वार्थसाधिके ।', 'शरण्ये त्र्यम्बके गौरि नारायणि नमोऽस्तु ते ॥'],
            'prayer' => 'Come to Mother Durga as Her child. Ask for Her strength, and rest in Her protection.',
        ],
        'shiva' => [
            'words' => ['shiva', 'rudra', 'siva '],
            'deity' => 'Lord Shiva',
            'shloka' => ['कर्पूरगौरं करुणावतारं संसारसारं भुजगेन्द्रहारम् ।', 'सदा वसन्तं हृदयारविन्दे भवं भवानीसहितं नमामि ॥'],
            'prayer' => 'Sit in the stillness of Lord Shiva. Let go of what troubles you, and receive His compassion.',
        ],
        'vishnu' => [
            'words' => ['vishnu', 'narayana', 'venkateswara'],
            'deity' => 'Lord Vishnu',
            'shloka' => ['शान्ताकारं भुजगशयनं पद्मनाभं सुरेशं', 'विश्वाधारं गगनसदृशं मेघवर्णं शुभाङ्गम् ।'],
            'prayer' => 'Bow to Lord Vishnu, who sustains all life. Pray for peace, protection and steady faith.',
        ],
        'vastu' => [
            'words' => ['griha', 'gruha', 'vastu', 'vaastu', 'house warming'],
            'deity' => 'Vastu Devata',
            'shloka' => ['वास्तोष्पते प्रति जानीह्यस्मान् स्वावेशो अनमीवो भवा नः ।', 'यत् त्वेमहे प्रति तन्नो जुषस्व शं नो भव द्विपदे शं चतुष्पदे ॥'],
            'prayer' => 'Ask the divine to bless your home first. May every room hold peace, health and togetherness.',
        ],
    ];

    /** @return array{deity: string, shloka: array<int, string>, prayer: string} */
    public static function for(string $poojaName): array
    {
        $name = Str::lower(Str::ascii($poojaName)) . ' ';

        foreach (self::DEITIES as $entry) {
            if (Str::contains($name, $entry['words'])) {
                return array_diff_key($entry, ['words' => true]);
            }
        }

        return self::DEFAULT;
    }

    /** Every text once, for the sheet a priest checks. */
    public static function all(): array
    {
        return [...array_values(self::DEITIES), self::DEFAULT];
    }
}
