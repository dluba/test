<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../verification/login.html');
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <title>Мои обращения</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="topbar">
        <strong><?= htmlspecialchars($_SESSION['userlogin']) ?></strong> |
        <a href="../verification/logout.php">Выйти</a>
    </div>
    
    <div class="container">
        <h2>Новое обращение</h2>
        <textarea id="desc" rows="5" placeholder="Опишите проблему..."></textarea>
        <button id="send">Отправить</button>

        <h2 style="margin-top:40px">Мои обращения</h2>
        <div style="margin-bottom:15px;">
            <input id="search" placeholder="Поиск..." style="width:320px;padding:10px;">
        </div>

        <table id="taskClient">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Создано</th>
                    <th>Изменено</th>
                    <th>Статус</th>
                    <th>Описание</th>
                    <th>Ответ администратора</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        const api = '../api/task.php';
        let sortField = 'id';
        let sortDir = 'asc';

        function load() {
            $.post(api, {
                action: 'list_client',
                search: $('#search').val()
            }, r => {
                $('#taskClient tbody').empty();
                if (!r.length) {
                    $('#taskClient tbody').append('<tr><td colspan="6" style="text-align:center;padding:40px;color:#999">Нет обращений</td></tr>');
                    return;
                }

                //сортировка
                r.sort((a, b) => {
                    if (a[sortField] < b[sortField]) return sortDir === 'asc' ? -1 : 1;
                    if (a[sortField] > b[sortField]) return sortDir === 'asc' ? 1 : -1;
                    return 0;
                });

                r.forEach(x => {
                    $('#taskClient tbody').append(`
                        <tr>
                            <td><strong>${x.id}</strong></td>
                            <td>${x.created_at}</td>
                            <td>${x.updated_at || ' '}</td>
                            <td>${x.status}</td>
                            <td style="max-width:400px;word-wrap:break-word;">${x.description.replace(/\n/g, '<br>')}</td>
                            <td style="max-width:400px;word-wrap:break-word;">${x.admin_response ? x.admin_response.replace(/\n/g, '<br>') : ''}</td>
                        </tr>
                    `);
                });
            }, 'json');
        }

        $('#send').click(() => {
            const desc = $('#desc').val().trim();
            if (!desc) return alert('Заполните описание');

            $('#send').prop('disabled', true).text('Отправка...');
            $.post(api, {
                action: 'create',
                description: desc
            }, r => {
                if (r.success) {
                    $('#desc').val('');
                    load();
                } else {
                    alert(r.error || 'Ошибка');
                }
                $('#send').prop('disabled', false).text('Отправить');
            }, 'json');
        });

        //сортировка по клику
        $('#taskClient th').click(function() {
            const fieldMap = {
                0: 'id',
                1: 'created_at',
                2: 'updated_at',
                3: 'status'
            };
            const index = $(this).index();
            if (!fieldMap[index]) return;
            sortField = fieldMap[index];
            sortDir = sortDir === 'asc' ? 'desc' : 'asc';
            $('#taskClient th').removeClass('sort-asc sort-desc');
            $(this).addClass(sortDir === 'asc' ? 'sort-asc' : 'sort-desc');
            load();
        });

        $('#search').on('input', load);

        load();
    </script>
</body>

</html>