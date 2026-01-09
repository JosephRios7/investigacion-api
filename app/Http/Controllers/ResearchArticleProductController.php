<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ResearchArticleProduct;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\User;
use App\Notifications\ResearchArticleProductValidatedNotification;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;

class ResearchArticleProductController extends Controller
{
    /**
     * Método para obtener los productos de un artículo de investigación.
     *
     * @param int $researchArticleId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProducts($researchArticleId)
    {
        try {
            $products = ResearchArticleProduct::where('research_article_id', $researchArticleId)->get();

            return response()->json([
                'message' => 'Productos obtenidos correctamente.',
                'data'    => $products,
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Error al obtener los productos.',
                'error'   => $ex->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }


    public function updateProductFile(Request $request, $productId)
    {
        $request->validate([
            'file' => 'required|mimes:pdf,doc,docx|max:5120',
        ]);

        try {
            $product = ResearchArticleProduct::findOrFail($productId);

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json(['error' => 'El archivo no es válido.'], Response::HTTP_BAD_REQUEST);
            }

            $fileName = $file->getClientOriginalName();
            $fileType = $file->getMimeType();
            $fileData = base64_encode(file_get_contents($file->getRealPath()));

            $product->file_data = $fileData;
            $product->file_name = $fileName;
            $product->file_type = $fileType;
            $product->status = 'subida';
            $product->save();

            return response()->json([
                'message' => 'Archivo actualizado correctamente.',
                'data'    => $product,
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Error al actualizar el archivo.',
                'error'   => $ex->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }


    /**
     * Método para actualizar el status del producto a "validado".
     *
     * @param int $productId
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateProduct($productId)
    {
        try {
            // Buscar el producto a validar
            $product = ResearchArticleProduct::findOrFail($productId);
            $product->status = 'validado';
            $product->save();

            // Obtener el artículo de investigación asociado al producto
            $researchArticle = ResearchArticles::findOrFail($product->research_article_id);

            // Crear la notificación
            $notification = new ResearchArticleProductValidatedNotification($product, $researchArticle);

            // Notificar a los administradores
            $adminUsers = User::role('admin')->get();
            Notification::send($adminUsers, $notification);

            // Notificar a los secretarios de investigación
            $secretaryUsers = User::role('secretary_research')->get();
            Notification::send($secretaryUsers, $notification);

            // Notificar a los miembros asociados al research article
            $memberUserIds = ResearchArticlesMembers::where('research_article_id', $researchArticle->id)
                ->pluck('user_id')
                ->toArray();
            $memberUsers = User::whereIn('id', $memberUserIds)->get();
            Notification::send($memberUsers, $notification);

            return response()->json([
                'message' => 'Producto validado y notificaciones enviadas correctamente.',
                'data'    => $product,
            ], Response::HTTP_OK);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Error al validar el producto.',
                'error'   => $ex->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }
    public function show($id)
    {
        $file = ResearchArticleProduct::find($id);

        if (!$file) {
            return response()->json(['error' => 'Archivo no encontrado'], Response::HTTP_NOT_FOUND);
        }

        // 🔥 Decodificar el archivo desde Base64
        $decodedFile = base64_decode($file->file_data);

        return response($decodedFile)
            ->header('Content-Type', $file->file_type)
            ->header('Content-Disposition', 'attachment; filename="' . $file->file_name . '"');
    }
}
