<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, SwitchC, Button, Space, Popconfirm};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Nav;

class NavController extends CrudController
{
    protected function getModelClass(): string
    {
        return Nav::class;
    }

    protected function getResourceName(): string
    {
        return '导航';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|unique:cms_navs,slug',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'name' => 'required|string|max:50',
            'slug' => "required|string|max:50|unique:cms_navs,slug,{$id}",
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ];
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入导航名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => '请输入唯一标识'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入描述'])],
                ['启用', 'is_active', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('导航管理')
            ->apiPrefix('/api/admin/cms/navs')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '名称', 'width' => 150],
                ['key' => 'slug', 'title' => '标识', 'width' => 150],
                ['key' => 'description', 'title' => '描述', 'width' => 250],
                ['key' => 'is_active', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/cms/navs/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'status', 'status' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->type('info')->on('click', [
                            CallAction::make('$nav.push', ['/cms/navs/{{ slotData.row.id }}/items']),
                        ])->text('菜单项'),
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/cms/navs/{{ slotData.row.id }}')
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
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '名称/标识', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增导航'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/navs/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/navs')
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
            ->modal('form', '{{ editingId ? "编辑导航" : "新增导航" }}', $form);

        return success($schema->build());
    }
}
