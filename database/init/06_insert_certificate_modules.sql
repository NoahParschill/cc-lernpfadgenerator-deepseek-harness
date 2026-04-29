-- Wir verknüpfen die Module einzeln über ihren Code mit dem Zertifikat
INSERT INTO certificate_modules (certificate_id, module_id)
SELECT 
    (SELECT id FROM certificates WHERE name = 'SDG Campus Zertifikat: Nachhaltige Entwicklung'), 
    id 
FROM modules 
WHERE module_code IN (
    -- Block 1
    'SDG7-CH-NAM', 'SDG4-CH-FLEX', 'SDG11-CH-CG', 'SDG11-V-UJC', 'SDG14-G-LUW',
    -- Block 2
    'SDG11-V-UGS', 'SDG11-V-LAE', 'SDG0-E-ENT', 'SDG11-V-DPT', 'SDG11-G-NSG',
    -- Block 3
    'SDG11-V-NMF', 'SDG11-V-MTSC', 'SDG7-G-ETC', 'SDG7-V-BIO', 'SDG16-V-SS',
    -- Block 4
    'SDG4-CH-COL', 'SDG11-V-MVN', 'SDG10-G-WUNG', 'SDG11-CH-CA', 'SDG11-V-BGI',
    -- Block 5
    'SDG7-V-GHCE', 'SDG7-V-BMK', 'SDG7-V-PTL', 'SDG13-G-MZK', 'SDG9-G-III',
    -- Block 6
    'SDG11-V-SZN', 'SDG11-V-EKB', 'SDG6-G-SWS', 'SDG7-CH-PTX', 'SDG3-G-GUW',
    -- Block 7
    'SDG4-V-DBNE', 'SDG1-G-KA', 'SDG7-V-TBW', 'SDG7-V-WKW', 'SDG4-G-HWB', 
    'SDG7-V-SKW', 'SDG7-G-BSE'
);