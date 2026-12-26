#ifdef _WIN32
#define _WIN32_WINNT 0x0A00
#endif

#include "httplib.h"
#include <fstream>
#include <iostream>
#include <iterator>
#include <string>

using namespace std;

// Simple DJB2 hash function
unsigned long long simpleHash(const string& text) {
    unsigned long long hash = 5381;
    for (size_t i = 0; i < text.length(); i++) {
        hash = hash * 33 + static_cast<unsigned char>(text[i]);
    }
    return hash;
}

// Trims whitespace and removes surrounding quotation marks from pasted file paths
string cleanPath(string path) {
    while (!path.empty() && (path.front() == ' ' || path.front() == '\t' || path.front() == '\r' || path.front() == '\n')) {
        path.erase(path.begin());
    }
    while (!path.empty() && (path.back() == ' ' || path.back() == '\t' || path.back() == '\r' || path.back() == '\n')) {
        path.pop_back();
    }
    if (path.length() >= 2 && path.front() == '"' && path.back() == '"') {
        return path.substr(1, path.length() - 2);
    }
    return path;
}

// Helper to format a number (0-999) as a 3-digit string
string toThreeDigits(int num) {
    string s = "000";
    s[0] = '0' + (num / 100) % 10;
    s[1] = '0' + (num / 10) % 10;
    s[2] = '0' + (num % 10);
    return s;
}

// Assigns a character to a specific 3-digit code in both lookup tables
void assignCode(unsigned char ch, int code, int byteToCode[], int codeToByte[]) {
    byteToCode[ch] = code;
    codeToByte[code] = ch;
}

// Builds a lossless 1-to-1 mapping where look-alike characters get matching leading digits
void initLookupTables(int byteToCode[], int codeToByte[]) {
    for (int i = 0; i < 256; i++) byteToCode[i] = -1;
    for (int i = 0; i < 1000; i++) codeToByte[i] = -1;

    // Visually similar number assignments (0-9 look-alikes)
    assignCode('O', 0,   byteToCode, codeToByte); // O looks like 0
    assignCode('o', 1,   byteToCode, codeToByte);

    assignCode('I', 100, byteToCode, codeToByte); // I / L look like 1
    assignCode('i', 101, byteToCode, codeToByte);
    assignCode('L', 102, byteToCode, codeToByte);
    assignCode('l', 103, byteToCode, codeToByte);

    assignCode('Z', 200, byteToCode, codeToByte); // Z looks like 2
    assignCode('z', 201, byteToCode, codeToByte);

    assignCode('E', 300, byteToCode, codeToByte); // E looks like 3
    assignCode('e', 301, byteToCode, codeToByte);

    assignCode('A', 400, byteToCode, codeToByte); // A looks like 4
    assignCode('a', 401, byteToCode, codeToByte);

    assignCode('S', 500, byteToCode, codeToByte); // S looks like 5
    assignCode('s', 501, byteToCode, codeToByte);

    assignCode('G', 600, byteToCode, codeToByte); // G looks like 6
    assignCode('g', 601, byteToCode, codeToByte);

    assignCode('T', 700, byteToCode, codeToByte); // T looks like 7
    assignCode('t', 701, byteToCode, codeToByte);

    assignCode('B', 800, byteToCode, codeToByte); // B looks like 8
    assignCode('b', 801, byteToCode, codeToByte);

    assignCode('P', 900, byteToCode, codeToByte); // P / q look like 9
    assignCode('p', 901, byteToCode, codeToByte);
    assignCode('q', 902, byteToCode, codeToByte);

    // Assign unique 3-digit codes to all remaining characters and binary bytes (0-255)
    int nextCode = 2;
    for (int b = 0; b < 256; b++) {
        if (byteToCode[b] == -1) {
            while (codeToByte[nextCode] != -1) {
                nextCode++;
            }
            assignCode(static_cast<unsigned char>(b), nextCode, byteToCode, codeToByte);
            nextCode++;
        }
    }
}

// Step 1: Reverse bytes -> Step 2: Convert to look-alike numbers -> Step 3: Caesar shift
string encryptContent(const string& data, const string& password, const int byteToCode[]) {
    string reversed;
    reversed.reserve(data.length());
    for (size_t i = data.length(); i > 0; i--) {
        reversed += data[i - 1];
    }

    int baseShift = static_cast<int>(simpleHash(password) % 1000);
    string encrypted;
    encrypted.reserve(reversed.length() * 3);

    for (size_t i = 0; i < reversed.length(); i++) {
        unsigned char ch = static_cast<unsigned char>(reversed[i]);
        int code = byteToCode[ch];
        int shift = (baseShift + static_cast<unsigned char>(password[i % password.length()])) % 1000;
        int cipherCode = (code + shift) % 1000;

        encrypted += toThreeDigits(cipherCode);
    }

    return encrypted;
}

// Reverse of encryption: Undo Caesar shift -> Map numbers back to bytes -> Un-reverse
bool decryptContent(const string& encrypted, const string& password, const int codeToByte[], string& outDecrypted, bool forceMode) {
    size_t usableLen = encrypted.length();
    if (usableLen % 3 != 0) {
        if (!forceMode) return false;
        usableLen -= (usableLen % 3);
    }

    int baseShift = static_cast<int>(simpleHash(password) % 1000);
    string reversed;
    reversed.reserve(usableLen / 3);

    for (size_t i = 0; i < usableLen; i += 3) {
        if (encrypted[i] < '0' || encrypted[i] > '9' ||
            encrypted[i + 1] < '0' || encrypted[i + 1] > '9' ||
            encrypted[i + 2] < '0' || encrypted[i + 2] > '9') {
            return false;
        }

        int cipherCode = (encrypted[i] - '0') * 100 +
                         (encrypted[i + 1] - '0') * 10 +
                         (encrypted[i + 2] - '0');

        size_t charIndex = i / 3;
        int shift = (baseShift + static_cast<unsigned char>(password[charIndex % password.length()])) % 1000;
        int code = (cipherCode - shift + 1000) % 1000;

        int originalByte = codeToByte[code];
        if (originalByte == -1) {
            if (!forceMode) return false;
            originalByte = code % 256;
        }

        reversed += static_cast<char>(originalByte);
    }

    outDecrypted.clear();
    outDecrypted.reserve(reversed.length());
    for (size_t i = reversed.length(); i > 0; i--) {
        outDecrypted += reversed[i - 1];
    }

    return true;
}

// Binary file I/O helpers
bool readFileBinary(const string& path, string& out) {
    ifstream inFile(path, ios::binary);
    if (!inFile) return false;
    out.assign((istreambuf_iterator<char>(inFile)), istreambuf_iterator<char>());
    return true;
}

bool writeFileBinary(const string& path, const string& data) {
    ofstream outFile(path, ios::binary);
    if (!outFile) return false;
    outFile.write(data.data(), static_cast<streamsize>(data.size()));
    return outFile.good();
}

// Escapes special characters so C++ can return valid JSON without external JSON libraries
string escapeJson(const string& s) {
    string out;
    out.reserve(s.size() + 8);
    for (unsigned char c : s) {
        switch (c) {
            case '\\': out += "\\\\"; break;
            case '"':  out += "\\\""; break;
            case '\n': out += "\\n";  break;
            case '\r': out += "\\r";  break;
            case '\t': out += "\\t";  break;
            default:
                if (c >= 0x20) out += static_cast<char>(c);
                break;
        }
    }
    return out;
}

void sendJson(httplib::Response& res, bool ok, const string& msg, const string& extraFields = "") {
    string body = "{\"ok\":" + string(ok ? "true" : "false") + ",\"message\":\"" + escapeJson(msg) + "\"";
    if (!extraFields.empty()) {
        body += "," + extraFields;
    }
    body += "}";
    res.set_content(body, "application/json");
}

int main() {
    int byteToCode[256];
    int codeToByte[1000];
    initLookupTables(byteToCode, codeToByte);

    httplib::Server svr;

    // Serve the HTML GUI at http://localhost:8080/
    svr.Get("/", [](const httplib::Request&, httplib::Response& res) {
        string html;
        if (!readFileBinary("index.html", html)) {
            res.status = 404;
            res.set_content("Error: index.html not found in the same folder as the executable.", "text/plain");
            return;
        }
        res.set_content(html, "text/html; charset=utf-8");
    });

    // OPTION 1: Encrypt a file (keeps original)
    svr.Post("/api/encrypt", [&byteToCode](const httplib::Request& req, httplib::Response& res) {
        string filePath = cleanPath(req.get_param_value("filePath"));
        string password = req.get_param_value("password");
        string outFilePath = cleanPath(req.get_param_value("outFilePath"));

        if (filePath.empty()) return sendJson(res, false, "Error: File path cannot be empty.");
        if (password.empty()) return sendJson(res, false, "Error: Password cannot be empty.");

        string content;
        if (!readFileBinary(filePath, content)) {
            return sendJson(res, false, "Error: Could not open the file: " + filePath);
        }

        if (outFilePath.empty()) outFilePath = filePath + ".enc";
        if (outFilePath == filePath) {
            return sendJson(res, false, "Error: Output path must be different so the original file remains untouched.");
        }

        string hashText = to_string(simpleHash(content));
        string combined = hashText + "\n" + content;
        string encrypted = encryptContent(combined, password, byteToCode);

        if (!writeFileBinary(outFilePath, encrypted)) {
            return sendJson(res, false, "Error: Could not create the encrypted file: " + outFilePath);
        }

        string msg = "Success! Original file kept at: " + filePath +
                     "\nEncrypted file created at: " + outFilePath +
                     "\nCiphertext length: " + to_string(encrypted.size()) + " digits";
        sendJson(res, true, msg, "\"outputPath\":\"" + escapeJson(outFilePath) + "\"");
    });

    // OPTION 2: Decrypt a file (with hash check)
    svr.Post("/api/decrypt", [&codeToByte](const httplib::Request& req, httplib::Response& res) {
        string filePath = cleanPath(req.get_param_value("filePath"));
        string password = req.get_param_value("password");
        string outFilePath = cleanPath(req.get_param_value("outFilePath"));

        if (filePath.empty()) return sendJson(res, false, "Error: File path cannot be empty.");
        if (password.empty()) return sendJson(res, false, "Error: Password cannot be empty.");

        string content;
        if (!readFileBinary(filePath, content)) {
            return sendJson(res, false, "Error: Could not open the file: " + filePath);
        }

        string decryptedCombined;
        if (!decryptContent(content, password, codeToByte, decryptedCombined, false)) {
            return sendJson(res, false, "Error: Wrong password (or file is not valid ciphertext). No file was created.");
        }

        size_t newlinePos = decryptedCombined.find('\n');
        if (newlinePos == string::npos) {
            return sendJson(res, false, "Error: Wrong password (or file is not encrypted). No file was created.");
        }

        string savedHash = decryptedCombined.substr(0, newlinePos);
        string originalContent = decryptedCombined.substr(newlinePos + 1);
        string checkHash = to_string(simpleHash(originalContent));

        if (savedHash != checkHash) {
            return sendJson(res, false, "Error: Wrong password (or file was modified). No file was created.");
        }

        if (outFilePath.empty()) outFilePath = filePath + ".dec";
        if (outFilePath == filePath) {
            return sendJson(res, false, "Error: Output path must be different so the encrypted file remains untouched.");
        }

        if (!writeFileBinary(outFilePath, originalContent)) {
            return sendJson(res, false, "Error: Could not create the decrypted file: " + outFilePath);
        }

        string msg = "Success! Password verified.\nEncrypted file kept at: " + filePath +
                     "\nDecrypted file created at: " + outFilePath;
        sendJson(res, true, msg, "\"outputPath\":\"" + escapeJson(outFilePath) + "\"");
    });

    // OPTION 3: Force decrypt (raw reverse + Caesar decrypt without hash check)
    svr.Post("/api/force-decrypt", [&codeToByte](const httplib::Request& req, httplib::Response& res) {
        string filePath = cleanPath(req.get_param_value("filePath"));
        string password = req.get_param_value("password");
        string outFilePath = cleanPath(req.get_param_value("outFilePath"));

        if (filePath.empty()) return sendJson(res, false, "Error: File path cannot be empty.");
        if (password.empty()) return sendJson(res, false, "Error: Password cannot be empty.");

        string content;
        if (!readFileBinary(filePath, content)) {
            return sendJson(res, false, "Error: Could not open the file: " + filePath);
        }

        if (outFilePath.empty()) outFilePath = filePath + ".dec";
        if (outFilePath == filePath) {
            return sendJson(res, false, "Error: Output path must be different so the encrypted file remains untouched.");
        }

        string forceDecrypted;
        if (!decryptContent(content, password, codeToByte, forceDecrypted, true)) {
            return sendJson(res, false, "Error: File does not contain valid numeric ciphertext.");
        }

        if (!writeFileBinary(outFilePath, forceDecrypted)) {
            return sendJson(res, false, "Error: Could not create the output file: " + outFilePath);
        }

        string msg = "Done! File force-decrypted (no hash check) to: " + outFilePath;
        sendJson(res, true, msg, "\"outputPath\":\"" + escapeJson(outFilePath) + "\"");
    });

    // OPTION 4: Print a single file's hash
    svr.Post("/api/hash", [](const httplib::Request& req, httplib::Response& res) {
        string filePath = cleanPath(req.get_param_value("filePath"));
        if (filePath.empty()) return sendJson(res, false, "Error: File path cannot be empty.");

        string content;
        if (!readFileBinary(filePath, content)) {
            return sendJson(res, false, "Error: Could not open the file: " + filePath);
        }

        string hashStr = to_string(simpleHash(content));
        sendJson(res, true, "File hash: " + hashStr, "\"hash\":\"" + hashStr + "\"");
    });

    // OPTION 5: Compare two files' hashes
    svr.Post("/api/compare", [](const httplib::Request& req, httplib::Response& res) {
        string path1 = cleanPath(req.get_param_value("path1"));
        string path2 = cleanPath(req.get_param_value("path2"));

        if (path1.empty() || path2.empty()) {
            return sendJson(res, false, "Error: Please enter both file paths.");
        }

        string content1, content2;
        if (!readFileBinary(path1, content1)) {
            return sendJson(res, false, "Error: Could not open the first file: " + path1);
        }
        if (!readFileBinary(path2, content2)) {
            return sendJson(res, false, "Error: Could not open the second file: " + path2);
        }

        unsigned long long hash1 = simpleHash(content1);
        unsigned long long hash2 = simpleHash(content2);
        bool match = (hash1 == hash2);

        string h1 = to_string(hash1);
        string h2 = to_string(hash2);
        string msg = "File 1 hash: " + h1 + "\nFile 2 hash: " + h2 + "\n" +
                     (match ? "Match! Both files have the same hash." : "No match. The files are different.");

        string extra = "\"hash1\":\"" + h1 + "\",\"hash2\":\"" + h2 + "\",\"match\":" + (match ? "true" : "false");
        sendJson(res, true, msg, extra);
    });

    cout << "Reverse Look-Alike Caesar Cipher & Hash Tool running at http://localhost:8080\n";
    cout << "Press Ctrl+C to stop the server.\n";

    // Bind to loopback only so only your machine can access the server
    svr.listen("127.0.0.1", 8080);
    return 0;
}