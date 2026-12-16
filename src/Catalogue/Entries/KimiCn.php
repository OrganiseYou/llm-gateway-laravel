<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Catalogue\Entries;

use OrganiseYou\LlmGateway\Adapter\OpenAiCompatible\ChatCompletionsAdapter;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Preset\BaseUrlRule;
use OrganiseYou\LlmGateway\Preset\ModelOverride;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Definition;

/**
 * The entry `kimi-cn` of the library's docs/design/adapters.md, section 9, row 19: the platform of Kimi (Moonshot AI)
 * for mainland China. A second entry and not a setting of `kimi`: another host, another company and another law
 * (decision G73), and a setting must never choose the host (G43). Keys of the two platforms are not shared; a 401 is
 * never a reason to try the other host.
 *
 * Every value comes from the library's docs/providers/kimi.md (read on 2026-11-27) and the library's design.
 *
 * Copied one to one from tests/Presets/KimiCn.php of organiseyou/llm-gateway 0.1.0, where the library proves it (the
 * library ships no presets, its decision G140). Only the namespace and the two texts the catalogue adds, whatYouNeed()
 * and factsRead(), are new; tests/Catalogue/LibraryCopyTest.php holds the preset and its options equal to the library's
 * copy, so a change of a fact is made in the library first.
 */
final readonly class KimiCn implements Definition
{
    /** The models of row 18 on which no tool can be forced. Decision G282. */
    public const array WITHOUT_FORCED_TOOL_CALL = ['kimi-k2.6', 'kimi-k2.7-code', 'kimi-k2.7-code-highspeed'];

    /** The options of row 19: those of row 18. */
    public const array OPTIONS = [
        'temperature' => 'not_accepted',
        'named_tool_choice' => 'required_single',
        'tool_strict' => 'false',
        'json_schema_strict' => 'false',
        'assistant_content_without_text' => 'empty_string',
        'reasoning_carrier' => 'message_field',
        'stream_end' => 'done_line',
    ];

    public static function preset(): Preset
    {
        return new Preset(
            id: 'kimi-cn',
            label: 'Kimi (Moonshot AI), mainland China',
            description: 'Kimi\'s platform for mainland China (platform.kimi.com), whose terms are with a Beijing company under mainland China law; you need an API key made in the console of that platform; a key of the international platform does not work here.',
            adapter: ChatCompletionsAdapter::class,
            baseUrlRule: BaseUrlRule::Fixed,
            defaultBaseUrl: 'https://api.moonshot.cn/v1',
            credentialKinds: [CredentialKind::BearerKey],
            keyHeader: null,
            fields: [],
            dataLocation: 'Not stated for the API; the privacy policy of the Beijing company says of personal information "我们将您的个人信息存储于中华人民共和国境内" (we store your personal information within the People\'s Republic of China) and that nothing is provided abroad without separate consent; the terms are under mainland China law, with another company than the international platform (condensed reading).',
            dataLocationSource: 'https://platform.kimi.com/docs/agreement/userprivacy.md',
            sendsNoStoreOption: false,
            adapterOptions: self::OPTIONS,
            modelOverrides: array_map(
                fn(string $model): ModelOverride => new ModelOverride($model, ['forced_tool_call' => 'none']),
                self::WITHOUT_FORCED_TOOL_CALL,
            ),
            storageNote: 'No request option against storing, and how long requests are kept is not stated; the pages disagree on training: the help centre says data sent through the API "不会被用于训练或改进 Kimi 的模型" (will not be used to train or improve Kimi\'s models), while the terms grant the provider the use of inputs, outputs and feedback "用于模型服务优化" (for optimising the model service), with no opt-out described (condensed reading).',
            storageNoteSource: 'https://www.kimi.com/zh-cn/help/kimi-api/api-data-security',
        );
    }

    public static function whatYouNeed(): string
    {
        return 'An API key made in the console of Kimi\'s platform for mainland China (platform.kimi.com); a key of the international platform does not work here. The address is fixed. The model: a name from the model list your key gives.';
    }

    public static function factsRead(): string
    {
        return '2026-11-27';
    }
}
