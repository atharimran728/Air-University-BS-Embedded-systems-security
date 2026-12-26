#include <iostream>
#include <fstream>
#include <string>

using namespace std;

// Simple DJB2 hash function (no extra headers needed)
unsigned long long simpleHash(string text) {
    unsigned long long hash = 5381;
    for (size_t i = 0; i < text.length(); i++) {
        hash = hash * 33 + (unsigned char)text[i];
    }
    return hash;
}

// Removes surrounding quotation marks from pasted file paths
string cleanPath(string path) {
    if (path.length() >= 2 && path[0] == '"' && path[path.length() - 1] == '"') {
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
    assignCode('O', 0, byteToCode, codeToByte); // O looks like 0
    assignCode('o', 1, byteToCode, codeToByte);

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
            assignCode((unsigned char)b, nextCode, byteToCode, codeToByte);
            nextCode++;
        }
    }
}

// Step 1: Reverse bytes -> Step 2: Convert to look-alike numbers -> Step 3: Caesar shift
string encryptContent(const string& data, const string& password, const int byteToCode[]) {
    // 1. Reverse the entire file content
    string reversed = "";
    reversed.reserve(data.length());
    for (size_t i = data.length(); i > 0; i--) {
        reversed += data[i - 1];
    }

    // 2 & 3. Map each reversed byte to its similar number and apply password Caesar shift
    int baseShift = (int)(simpleHash(password) % 1000);
    string encrypted = "";
    encrypted.reserve(reversed.length() * 3);

    for (size_t i = 0; i < reversed.length(); i++) {
        unsigned char ch = (unsigned char)reversed[i];
        int code = byteToCode[ch];
        int shift = (baseShift + (unsigned char)password[i % password.length()]) % 1000;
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

    int baseShift = (int)(simpleHash(password) % 1000);
    string reversed = "";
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
        int shift = (baseShift + (unsigned char)password[charIndex % password.length()]) % 1000;
        int code = (cipherCode - shift + 1000) % 1000;

        int originalByte = codeToByte[code];
        if (originalByte == -1) {
            if (!forceMode) return false;
            originalByte = code % 256;
        }

        reversed += (char)originalByte;
    }

    // Un-reverse back to original byte order
    outDecrypted = "";
    outDecrypted.reserve(reversed.length());
    for (size_t i = reversed.length(); i > 0; i--) {
        outDecrypted += reversed[i - 1];
    }

    return true;
}

int main() {
    int byteToCode[256];
    int codeToByte[1000];
    initLookupTables(byteToCode, codeToByte);

    string choice;

    while (true) {
        cout << "\n--- Reverse Look-Alike Caesar Cipher & Hash Tool ---\n";
        cout << "1. Encrypt a file (keeps original)\n";
        cout << "2. Decrypt a file (with hash check)\n";
        cout << "3. Force decrypt a file (no hash check)\n";
        cout << "4. Print a file's hash\n";
        cout << "5. Compare two files' hashes\n";
        cout << "6. Exit\n";
        cout << "Enter your choice (1-6): ";
        getline(cin, choice);

        if (choice == "6") {
            cout << "Exiting program. Goodbye!\n";
            break;
        }

        // --- OPTIONS 1, 2 & 3: ENCRYPT / DECRYPT / FORCE DECRYPT ---
        if (choice == "1" || choice == "2" || choice == "3") {
            string filePath;
            string password;

            cout << "Enter file path: ";
            getline(cin, filePath);
            filePath = cleanPath(filePath);

            cout << "Enter password: ";
            getline(cin, password);

            if (password.empty()) {
                cout << "Error: Password cannot be empty.\n";
                continue;
            }

            ifstream inFile(filePath, ios::binary);
            if (!inFile) {
                cout << "Error: Could not open the file.\n";
                continue;
            }

            string content = "";
            char ch;
            while (inFile.get(ch)) {
                content += ch;
            }
            inFile.close();

            if (choice == "1") {
                string outFilePath;
                cout << "Enter output path for encrypted file (or press Enter for " << filePath << ".enc): ";
                getline(cin, outFilePath);
                outFilePath = cleanPath(outFilePath);

                if (outFilePath.empty()) {
                    outFilePath = filePath + ".enc";
                }

                if (outFilePath == filePath) {
                    cout << "Error: Output path must be different so the original file remains untouched.\n";
                    continue;
                }

                string hashText = to_string(simpleHash(content));
                string combined = hashText + "\n" + content;
                string encrypted = encryptContent(combined, password, byteToCode);

                ofstream outFile(outFilePath, ios::binary);
                if (!outFile) {
                    cout << "Error: Could not create the encrypted file.\n";
                    continue;
                }
                outFile.write(encrypted.data(), encrypted.size());
                outFile.close();

                cout << "Success! Original file kept at: " << filePath << "\n";
                cout << "Encrypted file created at: " << outFilePath << "\n";
            }
            else if (choice == "2") {
                string decryptedCombined;
                if (!decryptContent(content, password, codeToByte, decryptedCombined, false)) {
                    cout << "Error: Wrong password (or file is not valid ciphertext). No file was created.\n";
                    continue;
                }

                size_t newlinePos = decryptedCombined.find('\n');
                if (newlinePos == string::npos) {
                    cout << "Error: Wrong password (or file is not encrypted). No file was created.\n";
                    continue;
                }

                string savedHash = decryptedCombined.substr(0, newlinePos);
                string originalContent = decryptedCombined.substr(newlinePos + 1);

                string checkHash = to_string(simpleHash(originalContent));
                if (savedHash != checkHash) {
                    cout << "Error: Wrong password (or file was modified). No file was created.\n";
                    continue;
                }

                string outFilePath;
                cout << "Enter output path for decrypted file (or press Enter for " << filePath << ".dec): ";
                getline(cin, outFilePath);
                outFilePath = cleanPath(outFilePath);

                if (outFilePath.empty()) {
                    outFilePath = filePath + ".dec";
                }

                if (outFilePath == filePath) {
                    cout << "Error: Output path must be different so the encrypted file remains untouched.\n";
                    continue;
                }

                ofstream outFile(outFilePath, ios::binary);
                if (!outFile) {
                    cout << "Error: Could not create the decrypted file.\n";
                    continue;
                }
                outFile.write(originalContent.data(), originalContent.size());
                outFile.close();

                cout << "Success! Password verified.\n";
                cout << "Encrypted file kept at: " << filePath << "\n";
                cout << "Decrypted file created at: " << outFilePath << "\n";
            }
            else {
                // Force decrypt: raw reverse + Caesar decrypt without hash verification
                string outFilePath;
                cout << "Enter output path for force-decrypted file (or press Enter for " << filePath << ".dec): ";
                getline(cin, outFilePath);
                outFilePath = cleanPath(outFilePath);

                if (outFilePath.empty()) {
                    outFilePath = filePath + ".dec";
                }

                if (outFilePath == filePath) {
                    cout << "Error: Output path must be different so the encrypted file remains untouched.\n";
                    continue;
                }

                string forceDecrypted;
                if (!decryptContent(content, password, codeToByte, forceDecrypted, true)) {
                    cout << "Error: File does not contain valid numeric ciphertext.\n";
                    continue;
                }

                ofstream outFile(outFilePath, ios::binary);
                if (!outFile) {
                    cout << "Error: Could not create the output file.\n";
                    continue;
                }
                outFile.write(forceDecrypted.data(), forceDecrypted.size());
                outFile.close();

                cout << "Done! File force-decrypted (no hash check) to: " << outFilePath << "\n";
            }
        }
        // --- OPTION 4: PRINT A SINGLE FILE'S HASH ---
        else if (choice == "4") {
            string filePath;
            cout << "Enter file path: ";
            getline(cin, filePath);
            filePath = cleanPath(filePath);

            ifstream inFile(filePath, ios::binary);
            if (!inFile) {
                cout << "Error: Could not open the file.\n";
                continue;
            }

            string content = "";
            char ch;
            while (inFile.get(ch)) {
                content += ch;
            }
            inFile.close();

            cout << "File hash: " << simpleHash(content) << "\n";
        }
        // --- OPTION 5: COMPARE TWO FILES' HASHES ---
        else if (choice == "5") {
            string path1, path2;

            cout << "Enter first file path: ";
            getline(cin, path1);
            path1 = cleanPath(path1);

            cout << "Enter second file path: ";
            getline(cin, path2);
            path2 = cleanPath(path2);

            ifstream file1(path1, ios::binary);
            if (!file1) {
                cout << "Error: Could not open the first file.\n";
                continue;
            }

            ifstream file2(path2, ios::binary);
            if (!file2) {
                cout << "Error: Could not open the second file.\n";
                file1.close();
                continue;
            }

            string content1 = "", content2 = "";
            char ch;
            while (file1.get(ch)) {
                content1 += ch;
            }
            while (file2.get(ch)) {
                content2 += ch;
            }
            file1.close();
            file2.close();

            unsigned long long hash1 = simpleHash(content1);
            unsigned long long hash2 = simpleHash(content2);

            cout << "File 1 hash: " << hash1 << "\n";
            cout << "File 2 hash: " << hash2 << "\n";

            if (hash1 == hash2) {
                cout << "Match! Both files have the same hash.\n";
            }
            else {
                cout << "No match. The files are different.\n";
            }
        }
        else {
            cout << "Invalid choice. Please enter a number from 1 to 6.\n";
        }
    }

    return 0;
}