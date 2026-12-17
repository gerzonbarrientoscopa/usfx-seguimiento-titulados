<?php

namespace app\controllers;

use app\models\Area;
use app\models\Carrera;
use app\models\Conocimientos;
use app\models\Estudios;
use app\models\Experiencia;
use app\models\Resptitulado;
use app\models\Respuesta;
use app\models\Titulado;
use app\models\TituladoSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
use yii\imagine\Image;
use Imagine\Image\Box; 

/**
 * TituladoController implements the CRUD actions for Titulado model.
 */
class TituladoController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }
    public function checkIfAdmin(){
        if (!Yii::$app->user->isGuest){
            if (Yii::$app->user->identity->user_type === 'admin' || Yii::$app->user->identity->user_type === 'director' || Yii::$app->user->identity->user_type === 'SuperAdmin'){
                return true;
            }
            else{
                return false;
            }
        }
    }
    public function checkIfUserIsTitulado(){
        if (Yii::$app->user->identity->user_type === 'titulado') {
            $user = Yii::$app->user->identity;
            if ($user && $user->titulado) {
                return true;
            } else {
                return false;
            }
        }
    }

    /**
     * Lists all Titulado models.
     *
     * @return string
     */
    public function actionIndex()
    {
        if (Yii::$app->user->isGuest){
            return $this->redirect(["site/index"]);
        }
        if(!$this->checkIfAdmin()){
            if ($this->checkIfUserIsTitulado()) {
                return $this->redirect(['view', 'CI' => Yii::$app->user->identity->titulado->CI]);
            } else {
                Yii::$app->session->setFlash('error', 'No puede acceder a esta página.');
                return $this->redirect(Yii::$app->request->referrer);
            }
        }
        
        $searchModel = new TituladoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        /*if (Yii::$app->user->identity->carreras != null) {
            $carrerasIds = Titulado::find()
                ->joinWith('carreras')
                ->where(['Carrera.codigoCarrera' => Yii::$app->session->get('codigoCarrera')])
                ->andWhere(['Carrera.CodigoSede' => Yii::$app->session->get('codigoSede')])
                ->select('titulado.CI')
                ->column();
            $dataProvider->query->andWhere(['CI' => $carrerasIds]);
        }*/

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Titulado model.
     * @param string $CI Ci
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($CI)
    {
        if (Yii::$app->user->isGuest){
            return $this->redirect(["site/index"]);
        }
        if (Yii::$app->user->identity->user_type === 'titulado') {
            $actualCI = Yii::$app->user->identity->titulado->CI;
            if ($CI != $actualCI) {
                return $this->render('view', [
                    'model' => $this->findModel($actualCI),
                ]);
            }
        }
        return $this->render('view', [
            'model' => $this->findModel($CI),
        ]);
    }

    /**
     * Creates a new Titulado model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        if (Yii::$app->user->isGuest){
            return $this->redirect(["site/index"]);
        }
        $model = new Titulado();

        if ($this->request->isPost) {
            $model->load($this->request->post());
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');
            $isValid = $model->validate();
            if ($model->imageFile === null) {
                $model->addError('imageFile', 'Seleccione una imagen.');
                $isValid = false;
            }

            if ($isValid) {
                $newImage = $this->storeProfileImage($model);
                if ($newImage !== null) {
                    $model->Foto = $newImage;
                    $model->imageFile = null;
                    try {
                        if ($model->save()) {
                            return $this->redirect(['view', 'CI' => $model->CI]);
                        }
                    } catch (\Throwable $e) {
                        $this->removeStoredProfileImage($newImage);
                        throw $e;
                    }
                    $this->removeStoredProfileImage($newImage);
                }
            }
        }

        return $this->render('create', [
            'model' => $model
        ]);
    }

    /**
     * Updates an existing Titulado model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param string $CI Ci
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($CI)
    {
        if (Yii::$app->user->isGuest){
            return $this->redirect(["site/index"]);
        }
        $model = $this->findModel($CI);
        $oldImage = $model->Foto;

        if ($this->request->isPost) {
            $model->load($this->request->post());
            $model->imageFile = UploadedFile::getInstance($model, 'imageFile');

            if ($model->validate()) {
                $newImage = null;
                $uploadValid = true;
                if ($model->imageFile !== null) {
                    $newImage = $this->storeProfileImage($model);
                    $uploadValid = $newImage !== null;
                    if ($uploadValid) {
                        $model->Foto = $newImage;
                    }
                }

                if ($uploadValid) {
                    $model->imageFile = null;
                    try {
                        if ($model->save()) {
                            if ($newImage !== null) {
                                $this->removeStoredProfileImage($oldImage);
                            }
                            return $this->redirect(['view', 'CI' => $model->CI]);
                        }
                    } catch (\Throwable $e) {
                        $this->removeStoredProfileImage($newImage);
                        throw $e;
                    }
                    $this->removeStoredProfileImage($newImage);
                }
            }
        }

        return $this->render('update', [
            'model' => $model
        ]);
    }

    private function storeProfileImage(Titulado $model): ?string
    {
        $imageFile = $model->imageFile;
        $extension = strtolower($imageFile->getExtension());
        if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            $model->addError('imageFile', 'El archivo debe ser una imagen PNG o JPEG.');
            return null;
        }

        $directory = Yii::getAlias('@webroot/images/titulados');
        if (!is_dir($directory) && !FileHelper::createDirectory($directory, 0755, true)) {
            $model->addError('imageFile', 'No se pudo guardar la imagen. Inténtelo nuevamente.');
            return null;
        }

        $fileName = 'perfil_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $filePath = $directory . DIRECTORY_SEPARATOR . $fileName;
        if (!$imageFile->saveAs($filePath)) {
            $model->addError('imageFile', 'No se pudo guardar la imagen. Inténtelo nuevamente.');
            return null;
        }

        return $fileName;
    }

    private function removeStoredProfileImage(?string $fileName): void
    {
        if (
            $fileName === null
            || !preg_match('/\Aperfil_[a-f0-9]{32}\.(?:png|jpe?g)\z/i', $fileName)
        ) {
            return;
        }

        $filePath = Yii::getAlias('@webroot/images/titulados') . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    /**
     * Deletes an existing Titulado model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param string $CI Ci
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($CI)
    {
        $titulado = Titulado::findOne(['CI' => $CI]);

        if (!$titulado) {
            throw new NotFoundHttpException('El titulado no fue encontrado.');
        }
        
        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($titulado->experiencias as $experiencia) {
                Conocimientos::deleteAll(['idAreaDesempenio' => $experiencia->areas]);
                Area::deleteAll(['idExperienciaLaboral' => $experiencia->id]);
            }
            Respuesta::deleteAll(['idRespTitulado' => $titulado->resptitulado->id]);
            Resptitulado::deleteAll(['CI' => $CI]);
            Estudios::deleteAll(['CI' => $CI]);
            Experiencia::deleteAll(['CI' => $CI]);
            Carrera::deleteAll(['CI' => $CI]);
            $titulado->delete();

            $transaction->commit();
            Yii::$app->session->setFlash('success', 'El titulado se ha eliminado con éxito.');
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', 'No se pudo completar la eliminación. Inténtelo nuevamente.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Titulado model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param string $CI Ci
     * @return Titulado the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($CI)
    {
        if (($model = Titulado::findOne(['CI' => $CI])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('El titulado no existe.');
    }
    
}
