<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../verification/login.html');
    exit;
}

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <title>Обращения клиентов</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="topbar">
        <strong><?= htmlspecialchars($_SESSION['userlogin']) ?></strong> |
        <a href="../verification/logout.php">Выйти</a>
    </div>

    <div class="container">
        <div style="margin:15px 0">
            <input id="search" placeholder="Поиск..." style="width:320px;padding:10px;margin-left:10px">
        </div>

        <table id="taskAdmin">
            <thead>
                <tr>
                    <th>ID↑↓</th>
                    <th>Клиент↑↓</th>
                    <th>Создано↑↓</th>
                    <th>Изменено↑↓</th>
                    <th>Статус↑↓</th>
                    <th>Описание</th>
                    <th>Ответ администратора</th>
                    <th>Теги</th>
                    <th>Сохранить</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        const api = '../api/task.php';
        let allTags = [];
        let sortField = 'id';
        let sortDir = 'asc';

        function loadTagsList() {
            $.post(api, { action: 'list_tags' }, tags => { allTags = tags; }, 'json');
        }

        function renderTagsSelector(id) {
            const sel = $(`#tag-${id}`);
            sel.empty();
            sel.append('<option value="">-- выбрать тег --</option>');
            allTags.forEach(t => {
                sel.append(`<option value="${t.name}">${t.name}</option>`);
            });
        }

        function load() {
            $.post(api, {
                action: 'list_admin',
                search: $('#search').val()
            }, r => {
                $('#taskAdmin tbody').empty();
                if (!r.length) {
                    $('#taskAdmin tbody').append('<tr><td colspan="9" style="text-align:center;padding:40px;color:#999">Нет задач</td></tr>');
                    return;
                }

                // сортировка
                r.sort((a, b) => {
                    if (a[sortField] < b[sortField]) return sortDir === 'asc' ? -1 : 1;
                    if (a[sortField] > b[sortField]) return sortDir === 'asc' ? 1 : -1;
                    return 0;
                });

                r.forEach(x => {
                    const tags = (x.tags || '').split(',').map(t => t.trim()).filter(Boolean);
                    const tagsHtml = tags.length ?
                        tags.map(t => `<span class="tag">${t} <a href="#" onclick="removeTag(${x.id}, '${t}');return false">x</a></span>`).join(' ') :
                        '';

                    $('#taskAdmin tbody').append(`
                        <tr>
                            <td><strong>${x.id}</strong></td>
                            <td>${x.userlogin}</td>
                            <td>${x.created_at}</td>
                            <td>${x.updated_at || ''}</td>
                            <td>
                                <select id="st-${x.id}">
                                    <option ${x.status==='ToDo'?'selected':''}>ToDo</option>
                                    <option ${x.status==='InProgress'?'selected':''}>InProgress</option>
                                    <option ${x.status==='Ready For Review'?'selected':''}>Ready For Review</option>
                                    <option ${x.status==='Done'?'selected':''}>Done</option>
                                </select>
                            </td>
                            <td style="max-width:300px;word-wrap:break-word;">${x.description.replace(/\n/g,'<br>')}</td>
                            <td><textarea id="resp-${x.id}">${x.admin_response || ''}</textarea></td>
                            <td>${tagsHtml}<br><select id="tag-${x.id}" onchange="addTag(${x.id})"></select></td>
                            <td><button onclick="save(${x.id})">Сохранить</button></td>
                        </tr>
                    `);

                    renderTagsSelector(x.id);
                });
            }, 'json');
        }

        function save(id) {
            $.post(api, {
                action: 'update_admin',
                task_id: id,
                status: $(`#st-${id}`).val(),
                admin_response: $(`#resp-${id}`).val()
            }, () => {
                alert('Сохранено');
                load();
            }, 'json');
        }

        function addTag(id) {
            const tag = $(`#tag-${id}`).val();
            if (tag) {
                $.post(api, { action: 'add_tag', task_id: id, tag }, () => { load(); });
            }
        }

        function removeTag(id, tag) {
            if (confirm(`Удалить тег "${tag}"?`)) {
                $.post(api, { action: 'remove_tag', task_id: id, tag }, () => { load(); });
            }
        }

        // сортировка по клику
        $('#taskAdmin th').click(function() {
            const fieldMap = {0:'id',1:'userlogin',2:'created_at',3:'updated_at',4:'status'};
            const index = $(this).index();
            if (!fieldMap[index]) return;
            sortField = fieldMap[index];
            sortDir = sortDir === 'asc' ? 'desc' : 'asc';
            $('#taskAdmin th').removeClass('sort-asc sort-desc');
            $(this).addClass(sortDir === 'asc' ? 'sort-asc' : 'sort-desc');
            load();
        });

        $('#search').on('input', load);

        loadTagsList();
        load();
    </script>
</body>
</html>