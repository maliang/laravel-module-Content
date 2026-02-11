<?php

namespace Modules\Content\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Button, Space, Popconfirm, Tag, InputNumber, ColorPicker};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Content\Models\Tag as TagModel;

class TagController extends CrudController
{
    protected function getModelClass(): string
    {
        return TagModel::class;
    }

    protected function getResourceName(): string
    {
        return '标签';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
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
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|unique:cms_tags,slug',
            'color' => 'nullable|string|max:20',
            'sort' => 'integer|min:0',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'name' => 'required|string|max:50',
            'slug' => "required|string|max:50|unique:cms_tags,slug,{$id}",
            'color' => 'nullable|string|max:20',
            'sort' => 'integer|min:0',
        ];
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入标签名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => '请输入唯一标识'])],
                ['颜色', 'color', ColorPicker::make()->props(['modes' => ['hex']]), ''],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0, 'placeholder' => '数字越小越靠前']), 0],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('标签管理')
            ->apiPrefix('/api/admin/cms/tags')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '名称', 'width' => 150, 'slot' => [
                    Tag::make()
                        ->props(['color' => '{{ slotData.row.color || undefined }}'])
                        ->children('{{ slotData.row.name }}'),
                ]],
                ['key' => 'slug', 'title' => '标识', 'width' => 150],
                ['key' => 'sort', 'title' => '排序', 'width' => 80],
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
                                FetchAction::make('/api/admin/cms/tags/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(800)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '名称/标识', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增标签'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/cms/tags/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/cms/tags')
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
            ->modal('form', '{{ editingId ? "编辑标签" : "新增标签" }}', $form);

        return success($schema->build());
    }
}
