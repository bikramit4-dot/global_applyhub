<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\View;

/**
 * Header navigation and footer link manager.
 */
final class NavigationController
{
    public function index(): void
    {
        $items = Database::select('SELECT * FROM navigation_items ORDER BY COALESCE(parent_id, 0), sort_order, id');
        $columns = Database::select('SELECT * FROM footer_columns ORDER BY sort_order, id');
        $links = Database::select('SELECT * FROM footer_links ORDER BY sort_order, id');

        $grouped = [];
        foreach ($links as $link) {
            $grouped[(int) $link['column_id']][] = $link;
        }
        foreach ($columns as &$column) {
            $column['links'] = $grouped[(int) $column['id']] ?? [];
        }

        View::render('admin.navigation.index', [
            'pageTitle' => 'Navigation & Footer',
            'admin' => Auth::user(),
            'items' => $items,
            'columns' => $columns,
        ], 'admin.layout');
    }

    public function save(): void
    {
        $action = (string) ($_POST['action'] ?? '');

        switch ($action) {
            case 'update_nav':
                $rows = (array) ($_POST['items'] ?? []);
                foreach ($rows as $id => $row) {
                    Database::execute(
                        'UPDATE navigation_items SET label = :label, url = :url, target = :target, is_cta = :cta,
                            is_enabled = :enabled, sort_order = :sort
                         WHERE id = :id',
                        [
                            'label' => mb_substr(trim((string) ($row['label'] ?? '')), 0, 80),
                            'url' => mb_substr(trim((string) ($row['url'] ?? '/')), 0, 255),
                            'target' => ($row['target'] ?? 'self') === 'blank' ? 'blank' : 'self',
                            'cta' => isset($row['is_cta']) ? 1 : 0,
                            'enabled' => isset($row['is_enabled']) ? 1 : 0,
                            'sort' => (int) ($row['sort_order'] ?? 0),
                            'id' => (int) $id,
                        ]
                    );
                }
                Auth::log('updated', 'Updated header navigation');
                flash('success', 'Header navigation saved.');
                break;

            case 'add_nav':
                $label = trim((string) ($_POST['label'] ?? ''));
                $url = trim((string) ($_POST['url'] ?? ''));
                if ($label === '' || $url === '') {
                    flash('error', 'A menu item needs both a label and a link.');
                    break;
                }
                Database::insert(
                    'INSERT INTO navigation_items (label, url, target, is_cta, is_enabled, sort_order)
                     VALUES (:label, :url, :target, 0, 1, :sort)',
                    [
                        'label' => mb_substr($label, 0, 80),
                        'url' => mb_substr($url, 0, 255),
                        'target' => ($_POST['target'] ?? 'self') === 'blank' ? 'blank' : 'self',
                        'sort' => (int) Database::scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM navigation_items'),
                    ]
                );
                Auth::log('created', 'Added navigation item: ' . $label);
                flash('success', 'Menu item added.');
                break;

            case 'delete_nav':
                Database::execute('DELETE FROM navigation_items WHERE id = :id', ['id' => (int) ($_POST['id'] ?? 0)]);
                Auth::log('deleted', 'Deleted a navigation item');
                flash('success', 'Menu item removed.');
                break;

            case 'update_columns':
                foreach ((array) ($_POST['columns'] ?? []) as $id => $row) {
                    Database::execute(
                        'UPDATE footer_columns SET title = :title, sort_order = :sort, is_enabled = :enabled WHERE id = :id',
                        [
                            'title' => mb_substr(trim((string) ($row['title'] ?? '')), 0, 80),
                            'sort' => (int) ($row['sort_order'] ?? 0),
                            'enabled' => isset($row['is_enabled']) ? 1 : 0,
                            'id' => (int) $id,
                        ]
                    );
                }
                foreach ((array) ($_POST['links'] ?? []) as $id => $row) {
                    Database::execute(
                        'UPDATE footer_links SET label = :label, url = :url, target = :target, sort_order = :sort, is_enabled = :enabled WHERE id = :id',
                        [
                            'label' => mb_substr(trim((string) ($row['label'] ?? '')), 0, 80),
                            'url' => mb_substr(trim((string) ($row['url'] ?? '/')), 0, 255),
                            'target' => ($row['target'] ?? 'self') === 'blank' ? 'blank' : 'self',
                            'sort' => (int) ($row['sort_order'] ?? 0),
                            'enabled' => isset($row['is_enabled']) ? 1 : 0,
                            'id' => (int) $id,
                        ]
                    );
                }
                Auth::log('updated', 'Updated footer links');
                flash('success', 'Footer saved.');
                break;

            case 'add_column':
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($title === '') {
                    flash('error', 'The footer column needs a title.');
                    break;
                }
                Database::insert('INSERT INTO footer_columns (title, sort_order) VALUES (:title, :sort)', [
                    'title' => mb_substr($title, 0, 80),
                    'sort' => (int) Database::scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM footer_columns'),
                ]);
                flash('success', 'Footer column added.');
                break;

            case 'delete_column':
                Database::execute('DELETE FROM footer_columns WHERE id = :id', ['id' => (int) ($_POST['id'] ?? 0)]);
                flash('success', 'Footer column removed.');
                break;

            case 'add_link':
                $columnId = (int) ($_POST['column_id'] ?? 0);
                $label = trim((string) ($_POST['label'] ?? ''));
                $url = trim((string) ($_POST['url'] ?? ''));
                if ($columnId <= 0 || $label === '' || $url === '') {
                    flash('error', 'A footer link needs a column, label and URL.');
                    break;
                }
                Database::insert(
                    'INSERT INTO footer_links (column_id, label, url, target, sort_order) VALUES (:column, :label, :url, :target, :sort)',
                    [
                        'column' => $columnId,
                        'label' => mb_substr($label, 0, 80),
                        'url' => mb_substr($url, 0, 255),
                        'target' => ($_POST['target'] ?? 'self') === 'blank' ? 'blank' : 'self',
                        'sort' => (int) Database::scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM footer_links WHERE column_id = :c', ['c' => $columnId]),
                    ]
                );
                flash('success', 'Footer link added.');
                break;

            case 'delete_link':
                Database::execute('DELETE FROM footer_links WHERE id = :id', ['id' => (int) ($_POST['id'] ?? 0)]);
                flash('success', 'Footer link removed.');
                break;

            default:
                flash('error', 'Unknown action.');
        }

        redirect('/admin/navigation');
    }
}
