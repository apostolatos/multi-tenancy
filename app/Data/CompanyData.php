<?php

namespace App\Data;

final readonly class CompanyData
{
    public function __construct(
        public string $name,
        public ?string $description,
    ) {
    }

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }

    /** @param array{name: string, description?: string|null} $validated */
    public static function fromValidated(array $validated): self
    {
        return new self($validated['name'], $validated['description'] ?? null);
    }

    /** @return array{name: string, description: string|null} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'description' => $this->description];
    }
}
