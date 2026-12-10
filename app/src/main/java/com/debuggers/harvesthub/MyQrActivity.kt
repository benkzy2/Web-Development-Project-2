
package com.debuggers.harvesthub

import android.content.ContentValues
import android.os.Bundle
import android.provider.MediaStore
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity

class MyQrActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_my_qr)

        // Get information from Intent
        // Temporary values are used for independent testing.

        val listingId = intent.getStringExtra("listingId") ?: "HH-001"
        val productName = intent.getStringExtra("productName") ?: "Fresh Vegetables"
        val quantity = intent.getStringExtra("quantity") ?: "2 items"
        val price = intent.getStringExtra("price") ?: "RM 10.00"
        val collectionArea = intent.getStringExtra("collectionArea")
            ?: "UNIMAS Campus Area"
        val orderStatus = intent.getStringExtra("orderStatus")
            ?: "Pending Collection"

        // Connect XML views
        val qrImage = findViewById<ImageView>(R.id.qrImage)

        val tvListingId = findViewById<TextView>(R.id.tvListingId)
        val tvProductName = findViewById<TextView>(R.id.tvProductName)
        val tvQuantity = findViewById<TextView>(R.id.tvQuantity)
        val tvPrice = findViewById<TextView>(R.id.tvPrice)
        val tvCollectionArea = findViewById<TextView>(R.id.tvCollectionArea)
        val tvOrderStatus = findViewById<TextView>(R.id.tvOrderStatus)

        // Display order information
        tvListingId.text = listingId
        tvProductName.text = productName
        tvQuantity.text = quantity
        tvPrice.text = price
        tvCollectionArea.text = collectionArea
        tvOrderStatus.text = orderStatus

        // Generate QR Code
        val qrText = """
            HARVESTHUB PICKUP PASS
            Order ID: $listingId
            Product: $productName
            Quantity: $quantity
            Price: $price
            Collection Area: $collectionArea
            Status: $orderStatus
        """.trimIndent()

        val qrBitmap = QRCodeManager.generateQRCode(qrText)
        qrImage.setImageBitmap(qrBitmap)

        // Save QR Code button
        val btnSaveQr = findViewById<LinearLayout>(R.id.btnSaveQr)

        btnSaveQr.setOnClickListener {
            saveQRCode(qrBitmap)
        }
    }


    private fun saveQRCode(bitmap: android.graphics.Bitmap) {
        var imageUri: android.net.Uri? = null

        try {
            val fileName = "HarvestHub_QR_${java.util.UUID.randomUUID()}.png"

            val values = ContentValues().apply {
                put(MediaStore.Images.Media.DISPLAY_NAME, fileName)
                put(MediaStore.Images.Media.MIME_TYPE, "image/png")
                put(
                    MediaStore.Images.Media.RELATIVE_PATH,
                    "Pictures/HarvestHub"
                )
                put(MediaStore.Images.Media.IS_PENDING, 1)
            }

            imageUri = contentResolver.insert(
                MediaStore.Images.Media.EXTERNAL_CONTENT_URI,
                values
            ) ?: throw Exception("Unable to create image file")

            val outputStream = contentResolver.openOutputStream(imageUri)
                ?: throw Exception("Unable to open image file")

            outputStream.use {
                val saved = bitmap.compress(
                    android.graphics.Bitmap.CompressFormat.PNG,
                    100,
                    it
                )

                if (!saved) {
                    throw Exception("QR Code compression failed")
                }
            }

            val completedValues = ContentValues().apply {
                put(MediaStore.Images.Media.IS_PENDING, 0)
            }

            contentResolver.update(imageUri, completedValues, null, null)

            Toast.makeText(
                this,
                "QR Code saved to Gallery!",
                Toast.LENGTH_LONG
            ).show()

        } catch (e: Exception) {
            imageUri?.let {
                contentResolver.delete(it, null, null)
            }

            Toast.makeText(
                this,
                "Error saving QR Code: ${e.message}",
                Toast.LENGTH_LONG
            ).show()
        }
    }

}
