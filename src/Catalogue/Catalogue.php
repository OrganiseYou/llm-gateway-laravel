<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue;

use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\AlephAlpha;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Claude;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Cohere;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Gemini;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Grok;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Kimi;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\KimiCn;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\LightOn;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\LmStudio;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Mistral;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\MistralEu;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAi;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAiCompatible;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\OpenAiEu;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Pleias;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\SiloAi;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\Stackit;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\VertexAi;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Entries\VertexAiEu;
use OrganiseYou\LlmGatewayLaravel\InvalidConfig;
use Throwable;

/**
 * The provider entries an application may use: the shipped ones that its config switches on, with the adapter
 * options of its config laid over them, then its own. Built from config on every resolve; it holds only the values
 * it built, never a key, a choice of an organisation or a result.
 */
final readonly class Catalogue
{
    /**
     * Every shipped entry, in the order of the library's docs/design/adapters.md, section 9. The library's design has
     * two more rows (azure-openai, kyutai) whose definitions the library has not built; they are not here.
     */
    public const array SHIPPED = [
        OpenAi::class,
        OpenAiEu::class,
        Claude::class,
        Gemini::class,
        VertexAi::class,
        VertexAiEu::class,
        Cohere::class,
        AlephAlpha::class,
        SiloAi::class,
        LightOn::class,
        Pleias::class,
        Mistral::class,
        MistralEu::class,
        Stackit::class,
        Grok::class,
        Kimi::class,
        KimiCn::class,
        LmStudio::class,
        OpenAiCompatible::class,
    ];

    /** @var array<string, Entry> by id, in order */
    private array $entries;

    /**
     * @param array<mixed> $entries the config key `entries`: per shipped id, `enabled` (bool) and `options` (adapter
     *                              options laid over the entry's own). An id that is not listed is off.
     * @param array<mixed> $custom the config key `custom_entries`: classes that implement Definition; each is on
     *
     * @throws InvalidConfig for an unknown id, a value of the wrong type, options the preset refuses, a class that
     *                       is no Definition, or two entries with one id
     */
    public function __construct(array $entries = [], array $custom = [])
    {
        $shipped = [];
        foreach (self::SHIPPED as $definition) {
            $shipped[$definition::preset()->id] = $definition;
        }

        $built = [];
        foreach ($entries as $id => $setting) {
            if (! is_string($id) || ! isset($shipped[$id])) {
                throw new InvalidConfig('llm-gateway.entries names an entry that is not shipped' . (is_string($id) && preg_match('/^[a-z][a-z0-9-]{0,63}$/D', $id) === 1 ? ': ' . $id : '') . '.');
            }
            if (! is_array($setting)) {
                throw new InvalidConfig('llm-gateway.entries.' . $id . ' must be an array with enabled and options.');
            }
            $enabled = $setting['enabled'] ?? false;
            $options = $setting['options'] ?? [];
            if (! is_bool($enabled)) {
                throw new InvalidConfig('llm-gateway.entries.' . $id . '.enabled must be true or false.');
            }
            if (! is_array($options)) {
                throw new InvalidConfig('llm-gateway.entries.' . $id . '.options must be an array.');
            }
            if ($enabled) {
                $built[$id] = self::entry($shipped[$id], $options, 'llm-gateway.entries.' . $id . '.options');
            }
        }

        // The shipped order, whatever the order of the config.
        $ordered = [];
        foreach (array_keys($shipped) as $id) {
            if (isset($built[$id])) {
                $ordered[$id] = $built[$id];
            }
        }

        foreach ($custom as $class) {
            if (! is_string($class) || ! is_subclass_of($class, Definition::class)) {
                throw new InvalidConfig('llm-gateway.custom_entries must list classes that implement ' . Definition::class . '.');
            }
            $entry = self::entry($class, [], 'llm-gateway.custom_entries');
            if (isset($ordered[$entry->id()]) || isset($shipped[$entry->id()])) {
                throw new InvalidConfig('llm-gateway.custom_entries holds the id ' . $entry->id() . ', which a shipped entry has.');
            }
            $ordered[$entry->id()] = $entry;
        }

        $this->entries = $ordered;
    }

    /**
     * The catalogue of the shipped entries, every one switched on, without options of a config.
     */
    public static function everyShippedEntry(): self
    {
        $entries = [];
        foreach (self::SHIPPED as $definition) {
            $entries[$definition::preset()->id] = ['enabled' => true];
        }

        return new self($entries);
    }

    /**
     * @return list<Entry>
     */
    public function entries(): array
    {
        return array_values($this->entries);
    }

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        return array_keys($this->entries);
    }

    public function find(string $id): ?Entry
    {
        return $this->entries[$id] ?? null;
    }

    /**
     * @throws UnknownEntry when no entry with this id is switched on
     */
    public function get(string $id): Entry
    {
        return $this->entries[$id] ?? throw new UnknownEntry($id);
    }

    /**
     * @throws UnknownEntry when no entry with this id is switched on
     */
    public function preset(string $id): Preset
    {
        return $this->get($id)->preset;
    }

    /**
     * @param class-string<Definition> $definition
     * @param array<mixed> $options
     */
    private static function entry(string $definition, array $options, string $key): Entry
    {
        try {
            $preset = $definition::preset();
            if ($options !== []) {
                /** @var array<string, bool|int|string> $options checked by the preset */
                $preset = $preset->withAdapterOptions($options);
            }

            return new Entry($preset, $definition::whatYouNeed(), $definition::factsRead(), $definition);
        } catch (Throwable $refused) {
            throw new InvalidConfig($key . ' is refused: ' . $refused->getMessage(), 0, $refused);
        }
    }
}
