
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
header('Content-Disposition: attachment; filename="Encuesta.xls"'); 
?>

<?php
use yii\helpers\Html;
if (!empty($modelEncuesta))
?>
<table>
<tr>
    <th>Nombre</th>
    <th>Fecha Llenado</th>
<?php foreach ($modelEncuesta->preguntas as $i => $pregunta): 

    echo "<th>".utf8_decode($pregunta->TextoPregunta)."</th>";
    if (!in_array($pregunta->TipoPregunta, ['A','L','P']))
        $opciones[$pregunta->id] = $pregunta->getOpcionesArray();
    $tipoPregunta[$pregunta->id] = $pregunta->TipoPregunta;
endforeach;?>
</tr>

<?php
foreach ($modelEncuesta->tituladosQueHanRespondido as $titulado)
{?>
        <tr>
            <td><?= utf8_decode($titulado->Nombres. ' ' . $titulado->ApPaterno . ' ' . $titulado->ApMaterno)?>  </td>
            <td><?= $titulado->getFechaRespuesta($modelEncuesta->id)?></td>
        <?php
        $respuestas = $modelEncuesta->getUserResponses($titulado->user_id);
                
        foreach($respuestas as $respuestasTitulado)
        {
            
            if (in_array($tipoPregunta[$respuestasTitulado->idPregunta], ['A','L','P']))
                    if ($tipoPregunta[$respuestasTitulado->idPregunta]=='P')
                        echo "<td>".$respuestasTitulado->TextoRespuesta+1 ."</td>";        
                    else
                        echo "<td>".utf8_decode($respuestasTitulado->TextoRespuesta) ."</td>";
            else{
                    $multiple = explode(',',$respuestasTitulado->TextoRespuesta);
                    $concatenado='';
                    if (count($multiple)>1)
                    {
                        foreach($multiple as $opcionesMultiples){
                                
                                $concatenado .='-'.$opciones[$respuestasTitulado->idPregunta][trim($opcionesMultiples)].'<br>';
                        }
                    }else{
                        try {
                            $concatenado= $opciones[$respuestasTitulado->idPregunta][trim($multiple[0])];
                        }
                        catch(exception $e)    
                        {
                            $concatenado='';
                        }
                    }

                echo "<td>".utf8_decode($concatenado) ."</td>";
            }
        }
    echo "</tr>";

}
?>
</tr>
</table>