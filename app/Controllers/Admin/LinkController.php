<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, SwitchC, Button, Space, Popconfirm, InputNumber, Avatar};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Link;

class LinkController extends CrudController
{
    protected function getModelClass(): string
    {
        return Link::class;
    }

    protected function getResourceName(): string
    {
        return '友情链接';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('url', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('group')) {
            $query->where('group', $request->input('group'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'url' => 'required|string|max:255|url',
            'logo' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'group' => 'nullable|string|max:50',
            'sort' => 'integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入链接名称'])],
                ['链接', 'url', Input::make()->props(['placeholder' => '请输入链接地址'])],
                ['Logo', 'logo', Input::make()->props(['placeholder' => '请输入Logo图片URL'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入描述'])],
                ['分组', 'group', Input::make()->props(['placeholder' => '请输入分组标识'])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['启用', 'is_active', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('友情链接管理')
            ->apiPrefix('/api/admin/cms/links')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'logo', 'title' => 'Logo', 'width' => 80, 'slot' => [
                    Avatar::make()->props([
                        'src' => '{{ slotData.row.logo }}',
                        'size' => 40,
                    ])->if('slotData.row.logo'),
                ]],
                ['key' => 'name', 'title' => '名称', 'width' => 150],
                ['key' => 'url', 'title' => '链接', 'width' => 250],
                ['key' => 'group', 'title' => '分组', 'width' => 100],
                ['key' => 'sort', 'title' => '排序', 'width' => 80],
                ['key' => 'is_active', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/links/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'status', 'status' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/cms/links/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1100)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '名称/链接', 'clearable' => true])],
                ['分组', 'group', Input::make()->props(['placeholder' => '分组标识', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增链接'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/links/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/links')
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
            ->modal('form', '{{ editingId ? "编辑链接" : "新增链接" }}', $form);

        return success($schema->build());
    }
}
