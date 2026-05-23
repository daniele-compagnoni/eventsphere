<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
    <xsl:output method="html" encoding="UTF-8" indent="yes"/>

    <xsl:template match="/">
        <xsl:text disable-output-escaping="yes">&lt;!DOCTYPE html&gt;</xsl:text>
        <html>
            <head>
                <meta charset="UTF-8"/>
                <title>EventSphere Biglietto Premium</title>
                
                <style>
                    /* =========================================
                       EventSphere - Foglio di Stile Biglietto
                       ========================================= */
                    
                    /* --- Base and Typography --- */
                    body { 
                        font-family: Helvetica, Arial, sans-serif; 
                        margin: 0; 
                        color: #1a1a1c; 
                    }

                    /* --- Layout Elements --- */
                    table.layout { 
                        width: 100%; 
                        border-collapse: collapse; 
                    }

                    /* --- Header --- */
                    .header-bar { 
                        background-color: #000000; 
                        color: #ffffff; 
                        padding: 12px 20px; 
                        font-size: 18px; 
                        font-weight: bold; 
                        letter-spacing: 2px; 
                        border-bottom: 3px solid #0a84ff; 
                    }
                    .accent { 
                        color: #0a84ff; 
                    }

                    /* --- Ticket Container --- */
                    .ticket-border { 
                        border: 2px solid #000000; 
                        background-color: #ffffff; 
                        margin-top: 15px; 
                    }

                    /* --- Event Typography --- */
                    .event-title { 
                        font-size: 26px; 
                        font-weight: bold; 
                        color: #111111; 
                        margin: 0 0 10px 0; 
                        padding-bottom: 12px; 
                        border-bottom: 1px solid #d1d1d6; 
                        text-transform: uppercase; 
                    }

                    /* --- Data Labels and Values --- */
                    .label { 
                        font-size: 10px; 
                        color: #86868b; 
                        text-transform: uppercase; 
                        font-weight: bold; 
                        letter-spacing: 1px; 
                    }
                    .value { 
                        font-size: 18px; 
                        font-weight: bold; 
                        color: #1a1a1c; 
                        display: block; 
                        margin-top: 3px; 
                    }

                    /* --- Info Box --- */
                    .info-box { 
                        background-color: #f8f8f9; 
                        border: 1px solid #e5e5ea; 
                        border-radius: 4px; 
                        padding: 15px; 
                        margin-top: 15px; 
                    }

                    /* --- Footer --- */
                    .footer { 
                        background-color: #f0f0f5; 
                        color: #6e6e73; 
                        text-align: justify; 
                        font-size: 9px; 
                        padding: 15px; 
                        border-top: 2px solid #000000; 
                        line-height: 1.4; 
                    }
                </style>
            </head>
            
            <body>
                <table style="width: 100%;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="vertical-align: top;">
                            
                            <!-- Header Bar -->
                            <div class="header-bar">
                                EVENT<b class="accent">SPHERE</b> 
                                <span style="font-weight: normal; font-size: 11px; color: #a4a4b2; float: right; margin-top: 3px;">BIGLIETTO</span>
                            </div>
                            
                            <!-- Event Cover Image -->
                            <xsl:if test="ticket_data/event/cover != ''">
                                <div style="text-align:center; border-bottom: 2px solid #1a1a1c;">
                                    <img src="{ticket_data/event/cover}" width="650" height="250" alt="Event Cover" />
                                </div>
                            </xsl:if>
                            
                            <!-- Contenuto principale del Biglietto -->
                            <div class="ticket-border">
                                <div style="padding: 20px;">
                                    
                                    <h1 class="event-title">
                                        <xsl:value-of select="ticket_data/event/title" />
                                    </h1>
                                    
                                    <!-- Informazioni del Partecipante -->
                                    <table class="layout" style="margin-top: 15px;">
                                        <tr>
                                            <td width="60%">
                                                <span class="label">Partecipante</span>
                                                <br/>
                                                <span class="value" style="font-size: 20px; color: #0a84ff;">
                                                    <xsl:value-of select="ticket_data/user/name" />
                                                </span>
                                                <span style="font-size: 13px; color: #6e6e73; margin-top: 4px; display: block;">
                                                    <xsl:value-of select="ticket_data/user/email" />
                                                </span>
                                            </td>
                                            
                                            <td width="40%" style="text-align: right; border-left: 1px solid #e5e5ea; padding-left: 15px;">
                                                <span class="label">Codice ID</span>
                                                <br/>
                                                <span class="value" style="font-size: 18px; letter-spacing: 1px;">
                                                    <xsl:value-of select="ticket_data/ticket/id" />
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                    
                                    <!-- Informazioni su Luogo, Data e Ora -->
                                    <div class="info-box">
                                        <table class="layout">
                                            <tr>
                                                <td width="50%" style="border-right: 1px solid #d1d1d6; padding-right: 15px;">
                                                    <span class="label">Data e Ora</span>
                                                    <br/>
                                                    <span class="value">
                                                        <xsl:value-of select="ticket_data/event/date" />
                                                    </span>
                                                </td>
                                                
                                                <td width="50%" style="padding-left: 15px;">
                                                    <span class="label">Luogo</span>
                                                    <br/>
                                                    <span class="value">
                                                        <xsl:value-of select="ticket_data/event/location" />
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                </div>
                            </div>
                            
                        </td>
                    </tr>
                    
                    <!-- Footer Section -->
                    <tr>
                        <td style="vertical-align: bottom;">
                            <div class="footer">
                                <b style="color:#000000;">BIGLIETTO D'INGRESSO UFFICIALE</b><br/><br/>
                                Questo biglietto costituisce una licenza revocabile regolata dai Termini e Condizioni Globali di EventSphere.
                                Il titolare accetta tutti i rischi relativi all'evento. Questo documento deve essere presentato
                                ai varchi d'ingresso per la scansione. La duplicazione, la rivendita o il trasferimento non autorizzato sono
                                severamente vietati e comporteranno la cancellazione. 
                            </div>
                        </td>
                    </tr>
                </table>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>