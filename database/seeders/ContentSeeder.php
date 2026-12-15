<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Support\Content\GermanLessonsSection;
use App\Support\Locales;
use App\Support\PageStatus;
use Illuminate\Database\Seeder;

/**
 * Website copy from the NOBARI requirements brief ("NOBARI Website
 * Requirements – Developer's Brief"), in English.
 *
 * German starts as a copy of the English text, so every German page renders,
 * and is flagged "Missing" in the admin until someone translates it and
 * approves it. Existing pages and FAQs are never overwritten: re-running the
 * seeder only adds what is missing.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $key => $page) {
            if (Page::query()->where('key', $key)->exists()) {
                continue;
            }

            Page::query()->create([
                'key' => $key,
                'title' => $this->everyLocale($page['title']),
                'meta_title' => $this->everyLocale($page['meta_title']),
                'meta_description' => $this->everyLocale($page['meta_description']),
                'sections' => $this->sectionsForEveryLocale($page['sections']),
                'status' => PageStatus::Published,
            ]);
        }

        if (Faq::query()->doesntExist()) {
            foreach ($this->faqs() as $index => [$question, $answer]) {
                Faq::query()->create([
                    'question' => $this->everyLocale($question),
                    'answer' => $this->everyLocale($answer),
                    'sort_order' => $index + 1,
                    'is_published' => true,
                ]);
            }
        }
    }

    /**
     * The page body for every language: English copied everywhere, except the
     * homepage German lessons section, which has its own German text
     * (App\Support\Content\GermanLessonsSection).
     *
     * @param  list<array{type: string, data: array<string, mixed>|null}>  $sections
     * @return array<string, list<array{type: string, data: array<string, mixed>}>>
     */
    private function sectionsForEveryLocale(array $sections): array
    {
        return collect(Locales::all())->mapWithKeys(fn (string $locale) => [
            $locale => array_map(
                fn (array $block) => $block['type'] === 'german_lessons'
                    ? ['type' => 'german_lessons', 'data' => GermanLessonsSection::data($locale)]
                    : $block,
                $sections,
            ),
        ])->all();
    }

    /**
     * The English value for every language: German is a placeholder copy.
     *
     * @return array<string, mixed>
     */
    private function everyLocale(mixed $english): array
    {
        return collect(Locales::all())->mapWithKeys(fn (string $locale) => [$locale => $english])->all();
    }

    /**
     * @return array<string, array{title: string, meta_title: string, meta_description: string, sections: list<array{type: string, data: array<string, mixed>}>}>
     */
    private function pages(): array
    {
        $whatWeDoItems = [
            ['icon' => 'database', 'title' => 'Data Processing & Management', 'text' => 'Collecting, organizing, structuring and validating market, product and business data.'],
            ['icon' => 'chart', 'title' => 'Data Analysis', 'text' => 'Turning structured data into useful information and insights.'],
            ['icon' => 'layers', 'title' => 'Digital Solutions', 'text' => 'Using digital tools and processes to improve how information and tasks are handled.'],
            ['icon' => 'workflow', 'title' => 'Artificial Intelligence', 'text' => 'Using AI-supported technologies and workflows to make processes smarter and more efficient.'],
        ];

        $joinSteps = [
            ['title' => 'Explore', 'text' => 'Learn about NOBARI and view available opportunities.'],
            ['title' => 'Register / Apply', 'text' => 'Complete the talent profile or apply for a specific role.'],
            ['title' => 'Submit', 'text' => 'Upload the required CV and supporting information.'],
            ['title' => 'Review', 'text' => 'The recruitment team reviews the submission for completeness and suitability.'],
            ['title' => 'Assessment', 'text' => 'Shortlisted candidates may be invited to an assessment or interview.'],
            ['title' => 'Update', 'text' => 'Candidates are contacted about relevant next steps or outcomes.'],
        ];

        $noGuarantee = 'Registration does not guarantee an interview, job offer or employment.';

        return [
            'home' => [
                'title' => 'Home',
                'meta_title' => 'NOBARI Pro Services | People, Data and Technology',
                'meta_description' => 'NOBARI is a technology-oriented company focused on data, digital solutions and AI. Explore opportunities or join the NOBARI Talent Network.',
                'sections' => [
                    ['type' => 'hero', 'data' => [
                        'eyebrow' => 'Built by People. Made for Tomorrow.',
                        'heading' => 'We Shape Tomorrow Through People, Data and Technology.',
                        'text' => 'NOBARI is a modern, technology-oriented company focused on data, digital solutions and artificial intelligence. We bring people and technology together to create smarter, more efficient and future-ready ways of working.',
                        'primary_label' => 'Join the NOBARI Talent Network',
                        'primary_target' => 'join',
                        'secondary_label' => 'Explore Opportunities',
                        'secondary_target' => 'careers',
                        'note' => null,
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'About NOBARI',
                        'heading' => 'We are not simply building a company. We are shaping the future.',
                        'body' => "We collect, structure and analyse large volumes of market, product and business data, transforming them into valuable information and solutions.\n\nBehind every technology, every idea and every step forward are people. And people make the difference.",
                        'highlights' => [],
                        'link_label' => 'More about NOBARI',
                        'link_target' => 'about',
                    ]],
                    ['type' => 'cards', 'data' => [
                        'label' => 'What we do',
                        'heading' => 'Data, digital solutions and AI-supported processes',
                        'intro' => 'Four areas of work, from raw data to smarter workflows.',
                        'items' => $whatWeDoItems,
                        'link_label' => 'What we do in detail',
                        'link_target' => 'what_we_do',
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'Why NOBARI',
                        'heading' => 'Be part of something that is just beginning.',
                        'body' => 'At NOBARI, we are looking for people who want to grow with us—people with ideas, ambition and the confidence to take responsibility. People who ask questions, explore new approaches and want their work to make a meaningful contribution.',
                        'highlights' => [
                            ['text' => 'Grow with us.'],
                            ['text' => 'Shape what comes next.'],
                            ['text' => 'Become part of NOBARI.'],
                        ],
                        'link_label' => 'Why NOBARI',
                        'link_target' => 'why_nobari',
                    ]],
                    // Filled in per language from GermanLessonsSection (Phase 11: the German Lessons page moved here).
                    ['type' => 'german_lessons', 'data' => null],
                    ['type' => 'steps', 'data' => [
                        'label' => 'How to join',
                        'heading' => 'From first look to next steps',
                        'intro' => null,
                        'items' => $joinSteps,
                        'note' => $noGuarantee,
                    ]],
                    ['type' => 'opportunities', 'data' => [
                        'label' => 'Featured opportunities',
                        'heading' => 'Open roles',
                        'intro' => 'Only current, approved opportunities are listed.',
                        'link_label' => 'See all opportunities',
                        'limit' => 3,
                        'empty_heading' => 'No open roles right now',
                        'empty_text' => 'Join the NOBARI Talent Network with your profile and CV. Your profile may be considered for relevant future opportunities, subject to your consent.',
                        'empty_button_label' => 'Join the Talent Network',
                    ]],
                    ['type' => 'faqs', 'data' => [
                        'label' => 'FAQs',
                        'heading' => 'Questions talents ask',
                        'intro' => null,
                        'limit' => 4,
                        'link_label' => 'All FAQs',
                    ]],
                    ['type' => 'cta', 'data' => [
                        'heading' => 'Questions about NOBARI?',
                        'text' => 'Get in touch with the NOBARI team.',
                        'button_label' => 'Contact us',
                        'button_target' => 'contact',
                    ]],
                ],
            ],

            'about' => [
                'title' => 'About NOBARI',
                'meta_title' => 'About NOBARI',
                'meta_description' => 'NOBARI is a modern, technology-oriented company focused on data, digital solutions and artificial intelligence. Meet the people behind it.',
                'sections' => [
                    ['type' => 'page_header', 'data' => [
                        'label' => 'About NOBARI',
                        'heading' => 'We are not simply building a company. We are shaping the future.',
                        'lead' => 'NOBARI is a modern, technology-oriented company focused on data, digital solutions and artificial intelligence.',
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'Our work',
                        'heading' => 'From data to solutions',
                        'body' => "We collect, structure and analyse large volumes of market, product and business data, transforming them into valuable information and solutions. By combining data processing and analysis with modern technologies and AI-supported processes, we aim to make workflows smarter, more efficient and ready for the future.\n\nOur ambition goes beyond adopting new technologies. We do not simply want to follow progress; we want to help shape it.",
                        'highlights' => [],
                        'link_label' => 'What we do',
                        'link_target' => 'what_we_do',
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'Our people',
                        'heading' => 'People make the difference.',
                        'body' => 'Behind every technology, every idea and every step forward are people. And people make the difference.',
                        'highlights' => [],
                        'link_label' => 'Why NOBARI',
                        'link_target' => 'why_nobari',
                    ]],
                    ['type' => 'cta', 'data' => [
                        'heading' => 'Grow with us.',
                        'text' => 'Join the NOBARI Talent Network and become part of what we build.',
                        'button_label' => 'Join the Talent Network',
                        'button_target' => 'join',
                    ]],
                ],
            ],

            'what_we_do' => [
                'title' => 'What We Do',
                'meta_title' => 'What We Do',
                'meta_description' => 'Data processing and management, data analysis, digital solutions and AI-supported processes: how NOBARI turns data into useful information.',
                'sections' => [
                    ['type' => 'page_header', 'data' => [
                        'label' => 'What we do',
                        'heading' => 'What We Do',
                        'lead' => 'We collect, structure and analyse market, product and business data, and turn it into useful information and solutions.',
                    ]],
                    ['type' => 'cards', 'data' => [
                        'label' => 'Our areas of work',
                        'heading' => 'Four areas, one goal: smarter ways of working',
                        'intro' => 'By combining data processing and analysis with modern technologies and AI-supported processes, we aim to make workflows smarter, more efficient and ready for the future.',
                        'items' => $whatWeDoItems,
                        'link_label' => null,
                        'link_target' => null,
                    ]],
                    ['type' => 'cta', 'data' => [
                        'heading' => 'Want to work with data, digital solutions and AI?',
                        'text' => 'See current opportunities or join the NOBARI Talent Network.',
                        'button_label' => 'Explore Opportunities',
                        'button_target' => 'careers',
                    ]],
                ],
            ],

            'why_nobari' => [
                'title' => 'Why NOBARI?',
                'meta_title' => 'Why NOBARI',
                'meta_description' => 'NOBARI is at the beginning of its story. Grow with us, take responsibility and help shape what NOBARI becomes.',
                'sections' => [
                    ['type' => 'page_header', 'data' => [
                        'label' => 'Why NOBARI',
                        'heading' => 'Why NOBARI?',
                        'lead' => 'Be part of something that is just beginning.',
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'The people we look for',
                        'heading' => 'People with ideas, ambition and the confidence to take responsibility',
                        'body' => "At NOBARI, we are looking for people who want to grow with us—people with ideas, ambition and the confidence to take responsibility. People who ask questions, explore new approaches and want their work to make a meaningful contribution.\n\nWe want to create an environment where people can develop, take responsibility, contribute ideas and play an active role in shaping what we build.",
                        'highlights' => [],
                        'link_label' => null,
                        'link_target' => null,
                    ]],
                    ['type' => 'text', 'data' => [
                        'label' => 'Grow with us',
                        'heading' => 'NOBARI is at the beginning of its story.',
                        'body' => "You can become part of our growth and help shape what NOBARI becomes. Together, we want to create new possibilities, use modern technologies and build something we can be proud of as a team.\n\nWe have ambitious goals, and we are looking for people who want to achieve them with us.",
                        'highlights' => [
                            ['text' => 'We do more than process data.'],
                            ['text' => 'We create solutions.'],
                            ['text' => 'We develop people.'],
                            ['text' => 'We shape the future.'],
                        ],
                        'link_label' => null,
                        'link_target' => null,
                    ]],
                    ['type' => 'cta', 'data' => [
                        'heading' => 'Grow with us. Shape what comes next. Become part of NOBARI.',
                        'text' => null,
                        'button_label' => 'Join the Talent Network',
                        'button_target' => 'join',
                    ]],
                ],
            ],

            'faqs' => [
                'title' => 'FAQs',
                'meta_title' => 'Frequently Asked Questions',
                'meta_description' => 'Answers about NOBARI, opportunities, applying, the Talent Network, German lessons and how your information is used.',
                'sections' => [
                    ['type' => 'page_header', 'data' => [
                        'label' => 'FAQs',
                        'heading' => 'Frequently asked questions',
                        'lead' => 'About NOBARI, opportunities, the Talent Network and German lessons.',
                    ]],
                    ['type' => 'faqs', 'data' => [
                        'label' => null,
                        'heading' => null,
                        'intro' => null,
                        'limit' => 0,
                        'link_label' => null,
                    ]],
                    ['type' => 'cta', 'data' => [
                        'heading' => 'Did not find your answer?',
                        'text' => 'Send us your question through the contact form.',
                        'button_label' => 'Contact us',
                        'button_target' => 'contact',
                    ]],
                ],
            ],

            'contact' => [
                'title' => 'Contact',
                'meta_title' => 'Contact NOBARI',
                'meta_description' => 'Questions about opportunities, the NOBARI Talent Network or German lessons? Contact the NOBARI team by email or through the form.',
                'sections' => [
                    ['type' => 'page_header', 'data' => [
                        'label' => 'Contact',
                        'heading' => 'Contact',
                        'lead' => 'Questions about opportunities, the Talent Network or German lessons? Send us a message.',
                    ]],
                    ['type' => 'contact', 'data' => [
                        'label' => 'Get in touch',
                        'heading' => 'Contact details',
                        'intro' => 'This form is for talent-related questions.',
                        'form_heading' => null,
                    ]],
                ],
            ],
        ];
    }

    /**
     * FAQs exactly as in the brief, in this order.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function faqs(): array
    {
        return [
            ['What is NOBARI?', 'NOBARI is a technology-oriented company focused on data, digital solutions and artificial intelligence.'],
            ['What kind of opportunities are available?', 'Only approved, current opportunities will be listed. Talents may also submit a general profile for consideration.'],
            ['How do I apply?', 'Select an advertised role and complete its application form, or join the NOBARI Talent Network by submitting your profile and CV.'],
            ['Can I register without applying for a specific role?', 'Yes, if general talent registration is enabled. Your profile may be considered for relevant future opportunities, subject to your consent.'],
            ['Does registration guarantee employment?', 'No. Registration is not a job offer or a guarantee of selection.'],
            ['Does NOBARI offer German lessons?', 'German lessons are part of NOBARI\'s talent-development approach to support communication and integration with German-speaking teams. Further details will be provided when confirmed.'],
            ['How will I be contacted?', 'NOBARI will use the contact details provided in your application or profile.'],
            ['Is there a fee to register or apply?', 'No, it is absolutely free. All you have to do is click to join the Talent Network.'],
            ['How is my information used?', 'Candidate information is used for recruitment and talent-related purposes as explained in the website privacy notice.'],
        ];
    }
}
