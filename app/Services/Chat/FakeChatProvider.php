<?php

namespace App\Services\Chat;

class FakeChatProvider implements ChatProvider
{
    public function reply(array $messages, string $systemPrompt): ChatReply
    {
        $lastMessage = $messages !== [] ? $messages[array_key_last($messages)]['content'] : '';

        $text = 'សួស្តីបងប្អូនកសិករ! ខ្ញុំបានទទួលសំណួររបស់អ្នកហើយ។ សូមពិនិត្យស្លឹកដំណាំ កាត់ស្លឹកដែលមានជំងឺចោល រក្សាការបង្ហូរទឹកឲ្យល្អ និងពិគ្រោះមន្ត្រីកសិកម្មមូលដ្ឋានសម្រាប់វិធីព្យាបាលត្រឹមត្រូវ។';

        if (str_contains($systemPrompt, 'Scan Context:')) {
            $text = 'លទ្ធផលស្កេនគឺជាការប៉ាន់ស្មានបឋមដោយ AI ប៉ុណ្ណោះ ហើយត្រូវការការពិនិត្យបញ្ជាក់បន្ថែម។ សូមកាត់ស្លឹកឈឺចោល រក្សាអនាម័យចម្ការ និងពិគ្រោះមន្ត្រីកសិកម្មមូលដ្ឋាន។';
        } elseif ($lastMessage !== '') {
            $text = 'សួស្តី! ចំពោះសំណួររបស់អ្នក សូមតាមដានសុខភាពដំណាំជាប្រចាំ បង្ហូរទឹកឲ្យល្អ កាត់ស្លឹកឈឺចោល និងពិគ្រោះមន្ត្រីកសិកម្មមុនប្រើថ្នាំព្យាបាលណាមួយ។';
        }

        return new ChatReply(
            text: $text,
            model: 'fake-gemini',
            usage: [
                'prompt_tokens' => 10,
                'completion_tokens' => 25,
                'total_tokens' => 35,
            ],
        );
    }
}
