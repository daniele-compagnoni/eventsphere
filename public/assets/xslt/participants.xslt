<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
    <xsl:output method="html" encoding="UTF-8" indent="yes"/>

    <xsl:template match="/participants_data">
        <xsl:text disable-output-escaping="yes">&lt;!DOCTYPE html&gt;</xsl:text>
        <html>
            <head>
                <meta charset="UTF-8"/>
                <title>EventSphere - Elenco dei partecipanti</title>
                
                <style>
                    /* =========================================
                       EventSphere - Foglio di Stile (Inline)
                       ========================================= */

                    /* --- Base Typography --- */
                    body { 
                        font-family: Helvetica, Arial, sans-serif; 
                        color: #1a1a1c; 
                        margin: 0; 
                    }

                    /* --- Header --- */
                    .header-bar { 
                        background-color: #000000; 
                        color: #ffffff; 
                        padding: 18px 25px; 
                        font-size: 20px; 
                        font-weight: bold; 
                        letter-spacing: 3px; 
                        border-bottom: 4px solid #f39c12; 
                        text-transform: uppercase; 
                    }
                    .accent { 
                        color: #f39c12; 
                    }

                    /* --- Stats Layout --- */
                    .stats-bar { 
                        background-color: #f5f5f7; 
                        border: 1px solid #d1d1d6; 
                        color: #1a1a1c; 
                        padding: 15px 25px; 
                        font-size: 14px; 
                        font-weight: bold; 
                        margin-bottom: 25px; 
                        border-left: 4px solid #f39c12; 
                    }

                    /* --- Table Elements --- */
                    table.roster { 
                        border-collapse: collapse; 
                        width: 100%; 
                        border: 1px solid #d1d1d6; 
                    }
                    table.roster th { 
                        background-color: #000000; 
                        color: #ffffff; 
                        font-weight: bold; 
                        padding: 14px; 
                        font-size: 12px; 
                        text-transform: uppercase; 
                        letter-spacing: 1px; 
                        text-align: left; 
                    }
                    table.roster td { 
                        padding: 14px; 
                        border-bottom: 1px solid #e5e5ea; 
                        font-size: 14px; 
                    }
                    td.count-cell { 
                        width: 5%; 
                        text-align: center; 
                        color: #86868b; 
                        font-weight: bold; 
                        border-right: 1px dashed #d1d1d6; 
                    }

                    /* --- Typography Specifics --- */
                    .pdf-title { 
                        font-size: 28px; 
                        font-weight: bold; 
                        margin: 25px 0 5px 0; 
                        color: #111111; 
                        letter-spacing: 1px; 
                    }
                    .disclaimer { 
                        font-size: 10px; 
                        color: #86868b; 
                        text-align: justify; 
                        margin-top: 50px; 
                        border-top: 2px solid #000000; 
                        padding-top: 15px; 
                        line-height: 1.6; 
                    }
                </style>
            </head>
            
            <body>
                <!-- Header Bar -->
                <div class="header-bar">
                    EVENT<b class="accent">SPHERE</b> 
                    <span style="font-weight: normal; font-size: 12px; color: #a4a4b2; float: right; margin-top: 4px;">
                        REGISTRO LOGISTICO SICURO
                    </span>
                </div>
                
                <!-- Event Cover Image -->
                <xsl:if test="event/cover != ''">
                    <div style="text-align:center; border-bottom: 3px solid #1a1a1c;">
                        <img src="{event/cover}" width="650" height="250" alt="Event Cover" />
                    </div>
                </xsl:if>

                <!-- Main Content Container -->
                <div style="padding: 0 25px;">
                    
                    <h1 class="pdf-title">REGISTRO DEI PARTECIPANTI</h1>
                    <h2 style="font-size: 18px; color: #6e6e73; margin: 0 0 25px 0; font-weight: normal; border-bottom: 1px solid #e5e5ea; padding-bottom: 15px;">
                        <xsl:value-of select="event/title"/>
                    </h2>
                    
                    <!-- Statistics Bar -->
                    <div class="stats-bar">
                        TOTALE REGISTRAZIONI VERIFICATE: 
                        <span style="color: #f39c12; font-size: 16px;">
                            <xsl:value-of select="count(participants/participant)"/>
                        </span>
                    </div>
                    
                    <!-- Roster Table -->
                    <table class="roster">
                        <thead>
                            <tr>
                                <th style="text-align:center;">#</th>
                                <th>Nome Completo</th>
                                <th>Email</th>
                                <th>Data di Prenotazione</th>
                            </tr>
                        </thead>
                        <tbody>
                            <xsl:for-each select="participants/participant">
                                <tr>
                                    <!-- Zebra Striping -->
                                    <xsl:if test="position() mod 2 = 1">
                                        <xsl:attribute name="style">background-color: #fafafa;</xsl:attribute>
                                    </xsl:if>
                                    
                                    <td class="count-cell">
                                        <xsl:value-of select="position()"/>
                                    </td>
                                    <td>
                                        <strong><xsl:value-of select="name"/></strong>
                                    </td>
                                    <td style="color: #0a84ff;">
                                        <xsl:value-of select="email"/>
                                    </td>
                                    <td style="color: #6e6e73; font-size: 12px;">
                                        <xsl:value-of select="date"/>
                                    </td>
                                </tr>
                            </xsl:for-each>
                        </tbody>
                    </table>
                    
                    <!-- Disclaimer / Footer -->
                    <div class="disclaimer">
                        <b style="color: #000000;">NOTA DI CONFIDENZIALITÀ E PROTEZIONE DEI DATI</b><br/> 
                        Questo documento e gli eventuali allegati contengono informazioni personali (PII) soggette alle normative GDPR, CCPA e alle leggi globali sulla protezione dei dati. Il presente registro viene generato esclusivamente per finalità operative e di verifica della sicurezza dell'organizzatore di EventSphere specificato. La riproduzione, la condivisione non autorizzata, la fotografia o l'archiviazione elettronica impropria di questo documento sono severamente vietate dalla legge. Al termine dell'evento, questa copia cartacea o digitale deve essere distrutta in modo sicuro.
                    </div>
                    
                </div>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>