<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Image, InputNumber, DatePicker};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Banner;

class BannerController extends CrudController
{
    protected function getModelClass(): string
    {
        return Banner::class;
    }

    protected function getResourceName(): string
    {
        return '轮播图';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('title', 'like', "%{$keyword}%");
        }

        if ($request->filled('position')) {
            $query->where('position', $request->input('position'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'image' => 'required|string|max:255',
            'url' => 'nullable|string|max:255',
            'target' => 'string|in:_self,_blank',
            'position' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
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
        $targetOptions = [
            ['label' => '当前窗口', 'value' => '_self'],
            ['label' => '新窗口', 'value' => '_blank'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['标题', 'title', Input::make()->props(['placeholder' => '请输入标题'])],
                ['图片', 'image', Input::make()->props(['placeholder' => '请输入图片URL'])],
                ['链接', 'url', Input::make()->props(['placeholder' => '请输入跳转链接'])],
                ['打开方式', 'target', Select::make()->props([
                    'options' => $targetOptions,
                ]), '_self'],
                ['位置', 'position', Input::make()->props(['placeholder' => '请输入位置标识，如 home'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入描述'])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['开始时间', 'start_at', DatePicker::make()->props(['type' => 'datetime', 'clearable' => true])],
                ['结束时间', 'end_at', DatePicker::make()->props(['type' => 'datetime', 'clearable' => true])],
                ['启用', 'is_active', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('轮播图管理')
            ->apiPrefix('/api/admin/cms/banners')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'image', 'title' => '图片', 'width' => 150, 'slot' => [
                    Image::make()->props([
                        'src' => '{{ slotData.row.image }}',
                        'width' => 120,
                        'height' => 60,
                        'objectFit' => 'cover',
                    ]),
                ]],
                ['key' => 'title', 'title' => '标题', 'width' => 180],
                ['key' => 'position', 'title' => '位置', 'width' => 100],
                ['key' => 'sort', 'title' => '排序', 'width' => 80],
                ['key' => 'is_active', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/banners/{{ slotData.row.id }}')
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
                                FetchAction::make('/api/admin/cms/banners/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1300)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '标题', 'clearable' => true])],
                ['位置', 'position', Input::make()->props(['placeholder' => '位置标识', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增轮播图'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/banners/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/banners')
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
            ->modal('form', '{{ editingId ? "编辑轮播图" : "新增轮播图" }}', $form);

        return success($schema->build());
    }
}
