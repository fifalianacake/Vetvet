<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vetvet - Liste Clients</title>
</head>

<body>
    <table border="1">
        <tr>
            <th>Nom</th>
            <th>Telephone</th>
            <th>Email</th>
        </tr>

        <?php foreach ($clients as $cli) { ?>
            <tr> 
                <td><?= $cli['nom'] ?></td>
                <td><?= $cli['telephone'] ?></td>
                <td><?= $cli['email'] ?></td>

            </tr>
        <?php } ?>
    </table>
</body>

</html>