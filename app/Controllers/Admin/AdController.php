<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Tag, InputNumber, DatePicker};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Ad;
use Modules\Content\Models\AdPosition;

class AdController extends CrudController
{
    protected function getModelClass(): string
    {
        return Ad::class;
    }

    protected function getResourceName(): string
    {
        return '广告';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['position'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('title', 'like', "%{$keyword}%");
        }

        if ($request->filled('position_id')) {
            $query->where('position_id', $request->input('position_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'position_id' => 'required|integer|exists:cms_ad_positions,id',
            'type' => 'required|string|in:image,html,code',
            'content' => 'required|string',
            'url' => 'nullable|string|max:255',
            'target' => 'string|in:_self,_blank',
            'sort' => 'integer|min:0',
            'is_active' => 'boolean',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function listUi(): array
    {
        $positionOptions = AdPosition::all()->map(fn($p) => ['label' => $p->name, 'value' => $p->id])->toArray();

        $typeOptions = [
            ['label' => '图片', 'value' => 'image'],
            ['label' => 'HTML', 'value' => 'html'],
            ['label' => '代码', 'value' => 'code'],
        ];

        $targetOptions = [
            ['label' => '当前窗口', 'value' => '_self'],
            ['label' => '新窗口', 'value' => '_blank'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['标题', 'title', Input::make()->props(['placeholder' => '请输入广告标题'])],
                ['广告位', 'position_id', Select::make()->props([
                    'placeholder' => '请选择广告位',
                    'options' => $positionOptions,
                ])],
                ['类型', 'type', Select::make()->props([
                    'options' => $typeOptions,
                ]), 'image'],
                ['内容', 'content', Input::make()->props(['type' => 'textarea', 'rows' => 4, 'placeholder' => '图片URL或HTML代码'])],
                ['链接', 'url', Input::make()->props(['placeholder' => '请输入跳转链接'])],
                ['打开方式', 'target', Select::make()->props([
                    'options' => $targetOptions,
                ]), '_blank'],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['开始时间', 'start_at', DatePicker::make()->props(['type' => 'datetime', 'clearable' => true])],
                ['结束时间', 'end_at', DatePicker::make()->props(['type' => 'datetime', 'clearable' => true])],
                ['启用', 'is_active', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('广告管理')
            ->apiPrefix('/api/admin/cms/ads')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'title', 'title' => '标题', 'width' => 180],
                ['key' => 'position.name', 'title' => '广告位', 'width' => 120, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children('{{ slotData.row.position?.name || "-" }}'),
                ]],
                ['key' => 'type', 'title' => '类型', 'width' => 80, 'slot' => [
                    Tag::make()->children('{{ slotData.row.type === "image" ? "图片" : (slotData.row.type === "html" ? "HTML" : "代码") }}'),
                ]],
                ['key' => 'view_count', 'title' => '展示', 'width' => 80],
                ['key' => 'click_count', 'title' => '点击', 'width' => 80],
                ['key' => 'sort', 'title' => '排序', 'width' => 80],
                ['key' => 'is_active', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/ads/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'status', 'status' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'start_at', 'title' => '开始时间', 'width' => 180],
                ['key' => 'end_at', 'title' => '结束时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/cms/ads/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '标题', 'clearable' => true])],
                ['广告位', 'position_id', Select::make()->props([
                    'placeholder' => '全部广告位',
                    'clearable' => true,
                    'options' => $positionOptions,
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增广告'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/ads/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/ads')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑广告" : "新增广告" }}', $form);

        return success($schema->build());
    }
}
