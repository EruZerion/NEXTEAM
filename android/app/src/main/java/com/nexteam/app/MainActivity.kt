package com.nexteam.app

import android.annotation.SuppressLint
import android.content.Context
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.View
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.TextView
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity

/**
 * Shell WebView untuk aplikasi NEXTEAM.
 *
 * - Alamat server bisa diubah langsung dari aplikasi (disimpan di SharedPreferences).
 * - Ada batas waktu 20 detik: bila server tidak menjawab, tampil layar error
 *   dengan tombol "Coba lagi" dan "Ubah alamat server" (bukan loading abadi).
 */
class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private lateinit var progress: ProgressBar
    private lateinit var errorBox: LinearLayout
    private lateinit var errorText: TextView

    private val handler = Handler(Looper.getMainLooper())
    private var timeoutTask: Runnable? = null

    private val prefs by lazy { getSharedPreferences("nexteam", Context.MODE_PRIVATE) }

    private val serverUrl: String
        get() = prefs.getString("server_url", null) ?: BuildConfig.APP_URL

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        setTheme(R.style.Theme_Nexteam)
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        webView = findViewById(R.id.webView)
        progress = findViewById(R.id.progress)
        errorBox = findViewById(R.id.errorBox)
        errorText = findViewById(R.id.errorText)

        findViewById<Button>(R.id.btnRetry).setOnClickListener { loadApp() }
        findViewById<Button>(R.id.btnSettings).setOnClickListener { showServerDialog() }

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            loadsImagesAutomatically = true
            useWideViewPort = true
            loadWithOverviewMode = true
        }

        webView.webViewClient = object : WebViewClient() {
            override fun onPageFinished(view: WebView?, url: String?) {
                cancelTimeout()
                progress.visibility = View.GONE
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    showError("Tidak bisa membuka server:\n${serverUrl}\n\n${error?.description ?: ""}")
                }
            }
        }
        webView.webChromeClient = WebChromeClient()

        loadApp()
    }

    private fun loadApp() {
        errorBox.visibility = View.GONE
        webView.visibility = View.VISIBLE
        progress.visibility = View.VISIBLE

        cancelTimeout()
        timeoutTask = Runnable {
            if (progress.visibility == View.VISIBLE) {
                showError("Server tidak menjawab dalam 20 detik.\n\nAlamat: $serverUrl\n\nPastikan server NEXTEAM menyala dan HP berada di jaringan yang sama.")
            }
        }.also { handler.postDelayed(it, 20_000) }

        webView.loadUrl(serverUrl)
    }

    private fun cancelTimeout() {
        timeoutTask?.let { handler.removeCallbacks(it) }
        timeoutTask = null
    }

    private fun showError(message: String) {
        cancelTimeout()
        progress.visibility = View.GONE
        webView.visibility = View.INVISIBLE
        errorText.text = message
        errorBox.visibility = View.VISIBLE
    }

    private fun showServerDialog() {
        val input = EditText(this).apply {
            setText(serverUrl)
            hint = "http://192.168.1.10:8000"
            setSelection(text.length)
        }
        val wrapper = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            val pad = (24 * resources.displayMetrics.density).toInt()
            setPadding(pad, pad / 2, pad, 0)
            addView(input)
        }

        AlertDialog.Builder(this)
            .setTitle("Alamat server NEXTEAM")
            .setMessage("Contoh:\n• HP & laptop satu WiFi: http://192.168.1.10:8000\n• Online: https://domain-kamu")
            .setView(wrapper)
            .setPositiveButton("Simpan") { _, _ ->
                val value = input.text.toString().trim().trimEnd('/')
                if (value.isNotEmpty()) {
                    prefs.edit().putString("server_url", value).apply()
                    loadApp()
                }
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    @Deprecated("Deprecated in Java")
    override fun onBackPressed() {
        if (webView.canGoBack()) webView.goBack() else super.onBackPressed()
    }

    override fun onDestroy() {
        cancelTimeout()
        webView.destroy()
        super.onDestroy()
    }
}
