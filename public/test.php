<?php

$users = [
    ["Pegawai Test","12345"],
    ["Sekretaris Test","12345"],
    ["Dian Seri Rezeki Kusumastuti, S.Hut, M.Si", "197001101994032005"],
    ["Wisnu Ramadhani, S.Kom", "197210102006041032"],
    ["Krisna Dwiharniati, S.Si., M.Si", "197506082001122001"],
    ["Yokanan, S.Pi, M.Si", "196908151989031003"],
    ["Esmiralda Eka Fitri, M.Si", "197809042003122001"],
    ["Julia Rosmaya Riasari, M.Si", "197207082003122001"],
    ["Titi Rahardianti Purnomo", "198410162009122004"],
    ["Ruhatamisari", "198304082009122002"],
    ["Umar Suryanaga, M.Si", "197905122003121001"],
    ["Nunung Aji Wibowo", "198602222014031001"],
    ["Endah Kartikawati, S.E, M.M", "196806072002122001"],
    ["Nawan Sukrisno, S.H, M.M", "197512071999031003"],
    ["Donna Sinthya Marliana, S.H, M.M", "197909152009102002"],
    ["Elmi Suryani, S.Sos, M.M", "196712162007012001"],
    ["Timbul Epratno Ginting, S.Pi, M.Si", "197304122005021003"],
    ["Iyan Kurniawan", "198603292014031002"],
    ["Endah Puspitasari", "198806192015032002"],
    ["Santi Damayanti", "197004141991032002"],
    ["Diki Hartanto, S.Sos, M.Si", "198307232001121001"],
    ["Ahmad Arif Suyoto, S.P.", "197706032011011008"],
    ["Bakti Wira Adhi Mochtar, S.Kom", "198208172005011003"],
    ["Dwi Sari Mamonto Putri, S.Si.", "199008212014032006"],
    ["Dyah Ayu Setyo Wulan, A.Md", "198006082005012004"],
    ["Bram Sumantri, A.Md", "198503252011011013"],
    ["Adefryan Kharisma Yuniarta, S.Pi", "199206302015031002"],
    ["Meri Herawaty, S.T.", "197803202009012002"],
    ["Mustopha Ahad, S.Si, M.P", "198210112014031003"],
    ["Jelia Sari, A.Md, S.A.P", "198901262010122002"],
    ["Ardiansyah Wirananda, S.Pi", "198907302019021002"],
    ["Yahya Tri Laksana, A.Md, S.Pd", "198411252010121001"],
    ["Ilham Maulidandi Rahmandika", "199807062025061003"],
    ["Andi Tri Rakhmat Akbar", "199910112025061003"],
    ["Nursita Dian Permatasari", "200006132025062005"],
    ["Anggo Nugroho", "198602182006041001"],
    ["Dea Alawiyah, S.P", "200206202025062005"],
    ["Erike Suroya, S.P", "199903022025062009"],
    ["Muhammad Mush'ab Adlan Rofi'uddin, S.Agr", "199905032025061002"],
    //Testing user
    ["Nurul Hasannah","cahayaul123"],
    ["M.Zaki Nabila Ibrahim","zakiajah123"],
    ["Aisha Zahra", "aishacuty123"],
    ["Fahri Akbar", "dedefahri123"],
];

foreach ($users as [$name, $nip]) {
    $email = $nip . '@ppsdm.com';
    $hash = password_hash($nip, PASSWORD_BCRYPT);

    echo "INSERT INTO users (name, email, role, password_hash) VALUES ";
    echo "('$name', '$email', 'STAFF', '$hash');\n";
}