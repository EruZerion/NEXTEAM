package com.nexteam.app

import android.annotation.SuppressLint
import android.content.Context
import android.net.Uri
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.View
import android.webkit.JavascriptInterface
import android.webkit.ValueCallback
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
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import java.io.File

/**
 * Shell WebView untuk NEXTEAM.
 *
 * Dua mode:
 *  - Online  : membuka server Laravel NEXTEAM di alamat yang bisa diatur pengguna.
 *  - Offline : memakai aplikasi ringan yang dibundel di dalam APK (assets/), dengan data
 *              tersimpan lokal di perangkat dan perhitungan TOPSIS di HP.
 *
 * Mode offline tidak butuh koneksi internet sama sekali.
 */
class MainActivity : AppCompatActivity() {

    companion object {
        private const val OFFLINE_URL = "file:///android_asset/index.html"
        private const val PREFS = "nexteam"
        private const val KEY_URL = "server_url"
        private const val TIMEOUT_MS = 20_000L
    }

    private lateinit var webView: WebView
    private lateinit var progress: ProgressBar
    private lateinit var errorBox: LinearLayout
    private lateinit var errorText: TextView

    private val handler = Handler(Looper.getMainLooper())
    private var timeoutTask: Runnable? = null
    private var fileCallback: ValueCallback<Array<Uri>>? = null

    private val prefs by lazy { getSharedPreferences(PREFS, Context.MODE_PRIVATE) }

    private val serverUrl: String
        get() = prefs.getString(KEY_URL, null) ?: BuildConfig.APP_URL

    private val filePicker =
        registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
            val callback = fileCallback ?: return@registerForActivityResult
            fileCallback = null
            callback.onReceiveValue(
                WebChromeClient.FileChooserParams.parseResult(result.resultCode, result.data)
            )
        }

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
        findViewById<Button>(R.id.btnOffline).setOnClickListener {
            prefs.edit().putString(KEY_URL, "offline").apply()
            loadApp()
        }

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            loadsImagesAutomatically = true
            useWideViewPort = true
            loadWithOverviewMode = true
            allowFileAccess = true
            allowContentAccess = true
        }

        webView.addJavascriptInterface(DataBridge(), "AndroidSaver")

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

        webView.webChromeClient = object : WebChromeClient() {
            override fun onShowFileChooser(
                webView: WebView?,
                callback: ValueCallback<Array<Uri>>?,
                params: FileChooserParams?
            ): Boolean {
                fileCallback?.onReceiveValue(null)
                fileCallback = callback
                return try {
                    filePicker.launch(params?.createIntent())
                    true
                } catch (exc: Exception) {
                    fileCallback = null
                    false
                }
            }
        }

        loadApp()
    }

    private fun loadApp() {
        errorBox.visibility = View.GONE
        webView.visibility = View.VISIBLE
        cancelTimeout()

        if (serverUrl == "offline") {
            progress.visibility = View.GONE
            webView.loadUrl(OFFLINE_URL)
            return
        }

        progress.visibility = View.VISIBLE
        timeoutTask = Runnable {
            if (progress.visibility == View.VISIBLE) {
                showError(
                    "Server tidak menjawab dalam 20 detik.\n\nAlamat: $serverUrl\n\n" +
                        "Pastikan server NEXTEAM menyala dan HP berada di jaringan yang sama, " +
                        "atau pakai mode offline."
                )
            }
        }.also { handler.postDelayed(it, TIMEOUT_MS) }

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
            setText(if (serverUrl == "offline") "" else serverUrl)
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
            .setMessage(
                "Contoh:\n• HP & laptop satu WiFi: http://192.168.1.10:8000\n" +
                    "• Online: https://domain-kamu\n" +
                    "• Tanpa server: ketik offline"
            )
            .setView(wrapper)
            .setPositiveButton("Simpan") { _, _ ->
                val value = input.text.toString().trim().trimEnd('/')
                if (value.isNotEmpty()) {
                    prefs.edit().putString(KEY_URL, value).apply()
                    loadApp()
                }
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    /** Menyimpan hasil ekspor dari halaman offline ke folder aplikasi. */
    inner class DataBridge {
        @JavascriptInterface
        fun save(filename: String, content: String): String {
            val dir = getExternalFilesDir(null) ?: filesDir
            val file = File(dir, filename)
            file.writeText(content)
            runOnUiThread {
                Toast.makeText(
                    this@MainActivity,
                    "Tersimpan: ${file.absolutePath}",
                    Toast.LENGTH_LONG
                ).show()
            }
            return file.absolutePath
        }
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
