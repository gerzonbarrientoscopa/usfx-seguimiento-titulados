
<?php
 header('Pragma: public'); 
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT'); // Date in the past    
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); 
header('Cache-Control: no-store, no-cache, must-revalidate'); // HTTP/1.1 
header('Cache-Control: pre-check=0, post-check=0, max-age=0'); // HTTP/1.1 
header('Pragma: no-cache'); 
header('Expires: 0'); 
header('Content-Transfer-Encoding: none'); 
header('Content-Type: application/vnd.ms-excel'); // This should work for IE & Opera 
header('Content-type: application/x-msexcel'); // This should work for the rest 
header('Content-Disposition: attachment; filename="lista.xls"'); 
?>
<?php
//use yii\grid\GridView;
?>
<?php /*GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'columns' => [
            'CI',
            'Nombres',
            'ApPaterno',
            'ApMaterno',
            'Celular',
			[
                'attribute' => 'Correo electrónico',
                'format' => 'raw',
                'value' => function ($model) {
                    $correoElectronico = $model->user->email;
                    return $correoElectronico;
                },
            ],
            [
                'attribute' => 'Carreras',
                'value' => function ($model) {
                    return implode(', ', $model->getCarreras()->select('NombreCarrera')->column());
                },
            ],
        ],
        
    ]); */
?>


<?php 
if (isset($titulados)&&(!empty($titulados)))
?>

<table>
    <tr><th>Nro</th>
        <th>Carnet de identidad</th>
        <th>Apellido Paterno</th>
        <th>Apellido Materno</th>
        <th>Nombres</th>
        <th>Celular</th>
        <th>Correo electrónico</th>
        <th>Carrera</th>
        <th>Sede</th>

</tr>
<?php
    $i=1;
    foreach($titulados AS $titulado)    
    {
        
echo <<<EOHTML
        <tr>
            <td>{$i}</td>
            <td>{$titulado['CI']}</td>
            <td>{$titulado['ApPaterno']}</td>
            <td>{$titulado['ApMaterno']}</td>
            <td>{$titulado['Nombres']}</td>

            <td>{$titulado['Celular']}</td>
            <td>{$titulado['Email']}</td>
            <td>{$titulado['NombreCarrera']}</td>
            <td>{$titulado['NombreSede']}</td>
        </tr>
EOHTML;
        $i++;
    }

?>
</table>
