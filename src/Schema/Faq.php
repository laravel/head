<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\SchemaType;

#[SchemaType('FAQPage')]
class Faq extends SchemaObject
{
    /** @var array<int, array<string, mixed>> */
    protected array $questions = [];

    /**
     * @param  string|SchemaObject  $answer  The answer text, or an Answer schema object carrying its own properties.
     * @param  array<string, mixed>  $attributes  Additional Question properties, such as url, datePublished, or answerCount.
     */
    public function question(string $name, string|SchemaObject $answer, array $attributes = []): static
    {
        // Snapshot now so later changes to a passed Answer object don't leak into already-added questions.
        $this->questions[] = [
            '@type' => 'Question',
            'name' => $name,
            'acceptedAnswer' => $answer instanceof SchemaObject ? $answer->toArray() : [
                '@type' => 'Answer',
                'text' => $answer,
            ],
            ...array_map($this->coerce(...), $attributes),
        ];

        return $this->set('mainEntity', $this->questions);
    }

    /** @param array<array-key, string|SchemaObject> $questions Questions keyed to their answers. */
    public function questions(array $questions): static
    {
        foreach ($questions as $name => $answer) {
            $this->question((string) $name, $answer);
        }

        return $this;
    }
}
